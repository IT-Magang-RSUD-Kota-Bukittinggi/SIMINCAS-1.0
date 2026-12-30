<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClaimFile;
use App\Models\ClaimFileChecklist;
use App\Models\MasterChecklist;
use App\Models\Notification;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UnitBerkasController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $unit = $this->resolveUnit($user);

        $claimsQuery = ClaimFile::query()
            ->with([
                'unit',
                'checklists' => fn($query) => $query->orderBy('checklist_item_id'),
                'feedbacks' => fn($query) => $query->latest('created_at')->with('sender'),
            ])
            ->orderByDesc('service_date')
            ->orderByDesc('claim_files_id');

        if ($unit) {
            $claimsQuery->where('unit_id', $unit->unit_id);
        }

        $unitType = $unit?->unit_type ?? 'rawat_jalan';

        $masterChecklists = MasterChecklist::query()
            ->where('is_active', true)
            ->where(function ($query) use ($unitType) {
                $query->where('unit_type', $unitType)
                    ->orWhere('unit_type', 'all');
            })
            ->orderByDesc('is_mandatory')
            ->orderBy('checklist_id')
            ->get();

        $mandatoryMasterDocs = $masterChecklists->where('is_mandatory', true)->values();

        $claims = $claimsQuery->get()->map(function (ClaimFile $claim) use ($mandatoryMasterDocs) {
            return $this->transformClaim($claim, $mandatoryMasterDocs);
        })->values();

        $availableDocs = $masterChecklists->map(fn(MasterChecklist $doc) => [
            'id' => $doc->checklist_id,
            'name' => $doc->document_name,
            'is_mandatory' => (bool) $doc->is_mandatory,
            'unit_type' => $doc->unit_type,
        ])->values();

        $unitDisplayName = $unit?->unit_name ?? 'Poliklinik Jantung';
        $unitCategoryLabel = match ($unit?->unit_type) {
            'rawat_inap' => 'Rawat Inap',
            'igd' => 'IGD',
            default => 'Rawat Jalan',
        };

        return view('unit.berkas', [
            'unit' => $unit,
            'unitDisplayName' => $unitDisplayName,
            'unitCategoryLabel' => $unitCategoryLabel,
            'claimsData' => $claims,
            'masterDocsData' => $availableDocs,
        ]);
    }

    public function updateSep(Request $request, ClaimFile $claimFile): JsonResponse
    {
        $this->authorizeClaim($request, $claimFile);

        $validated = $request->validate([
            'no_sep' => ['nullable', 'string', 'max:50'],
        ]);

        $noSep = trim((string) ($validated['no_sep'] ?? ''));

        DB::transaction(function () use ($claimFile, $noSep) {
            $claimFile->no_sep = $noSep !== '' ? $noSep : null;
            $this->recalculateStatus($claimFile);
            $claimFile->save();
        });

        $claimFile->load(['unit', 'checklists', 'feedbacks' => fn($q) => $q->latest('created_at')]);

        return response()->json([
            'message' => 'Nomor SEP tersimpan.',
            'claim' => $this->transformClaim($claimFile, $this->mandatoryDocsForClaim($claimFile)),
        ]);
    }

    public function updateChecklistItem(Request $request, ClaimFile $claimFile): JsonResponse
    {
        $this->authorizeClaim($request, $claimFile);

        $validated = $request->validate([
            'checklist_item_id' => ['nullable', 'integer'],
            'checklist_id' => ['nullable', 'integer'],
            'document_name' => ['required', 'string', 'max:150'],
            'is_checked' => ['required', 'boolean'],
            'missing_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $userId = $request->user()->user_id;

        DB::transaction(function () use ($claimFile, $validated, $userId) {
            $item = null;

            if (!empty($validated['checklist_item_id'])) {
                $item = ClaimFileChecklist::query()
                    ->where('claim_files_id', $claimFile->claim_files_id)
                    ->where('checklist_item_id', $validated['checklist_item_id'])
                    ->first();
            }

            if (!$item && !empty($validated['checklist_id'])) {
                $item = ClaimFileChecklist::query()
                    ->where('claim_files_id', $claimFile->claim_files_id)
                    ->where('checklist_id', $validated['checklist_id'])
                    ->first();
            }

            if (!$item) {
                $item = new ClaimFileChecklist([
                    'claim_files_id' => $claimFile->claim_files_id,
                    'checklist_id' => $validated['checklist_id'] ?? null,
                    'document_name' => $validated['document_name'],
                    'is_custom' => empty($validated['checklist_id']),
                ]);
            }

            $item->is_checked = (bool) $validated['is_checked'];
            $item->missing_reason = $item->is_checked ? null : (trim((string) ($validated['missing_reason'] ?? '')) ?: null);
            $item->updated_by = $userId;
            $item->save();

            $claimFile->unsetRelation('checklists');
            $this->recalculateStatus($claimFile);
            $claimFile->save();
        });

        $claimFile->load(['unit', 'checklists', 'feedbacks' => fn($q) => $q->latest('created_at')]);

        return response()->json([
            'message' => 'Checklist diperbarui.',
            'claim' => $this->transformClaim($claimFile, $this->mandatoryDocsForClaim($claimFile)),
        ]);
    }

    public function checkAll(Request $request, ClaimFile $claimFile): JsonResponse
    {
        $this->authorizeClaim($request, $claimFile);

        $userId = $request->user()->user_id;
        $mandatoryDocs = $this->mandatoryDocsForClaim($claimFile);

        DB::transaction(function () use ($claimFile, $userId, $mandatoryDocs) {
            foreach ($mandatoryDocs as $doc) {
                $item = ClaimFileChecklist::query()->firstOrNew([
                    'claim_files_id' => $claimFile->claim_files_id,
                    'checklist_id' => $doc->checklist_id,
                ]);
                $item->document_name = $doc->document_name;
                $item->is_custom = false;
                $item->is_checked = true;
                $item->missing_reason = null;
                $item->updated_by = $userId;
                $item->save();
            }

            ClaimFileChecklist::query()
                ->where('claim_files_id', $claimFile->claim_files_id)
                ->update([
                    'is_checked' => true,
                    'missing_reason' => null,
                    'updated_by' => $userId,
                ]);

            $claimFile->unsetRelation('checklists');
            $this->recalculateStatus($claimFile);
            $claimFile->save();
        });

        $claimFile->load(['unit', 'checklists', 'feedbacks' => fn($q) => $q->latest('created_at')]);

        return response()->json([
            'message' => 'Semua dokumen ditandai lengkap.',
            'claim' => $this->transformClaim($claimFile, $mandatoryDocs),
        ]);
    }

    public function addDocuments(Request $request, ClaimFile $claimFile): JsonResponse
    {
        $this->authorizeClaim($request, $claimFile);

        $validated = $request->validate([
            'checklist_ids' => ['required', 'array', 'min:1'],
            'checklist_ids.*' => ['integer', 'exists:master_checklists,checklist_id'],
        ]);

        $userId = $request->user()->user_id;

        $masterDocs = MasterChecklist::query()
            ->whereIn('checklist_id', $validated['checklist_ids'])
            ->where('is_active', true)
            ->where(function ($query) use ($claimFile) {
                $unitType = $claimFile->unit?->unit_type ?? 'rawat_jalan';
                $query->where('unit_type', $unitType)
                    ->orWhere('unit_type', 'all');
            })
            ->get();

        DB::transaction(function () use ($claimFile, $masterDocs, $userId) {
            foreach ($masterDocs as $doc) {
                $exists = ClaimFileChecklist::query()
                    ->where('claim_files_id', $claimFile->claim_files_id)
                    ->where('checklist_id', $doc->checklist_id)
                    ->exists();

                if (!$exists) {
                    ClaimFileChecklist::create([
                        'claim_files_id' => $claimFile->claim_files_id,
                        'checklist_id' => $doc->checklist_id,
                        'document_name' => $doc->document_name,
                        'is_custom' => false,
                        'is_checked' => false,
                        'missing_reason' => null,
                        'updated_by' => $userId,
                    ]);
                }
            }

            $claimFile->unsetRelation('checklists');
            $this->recalculateStatus($claimFile);
            $claimFile->save();
        });

        $claimFile->load(['unit', 'checklists', 'feedbacks' => fn($q) => $q->latest('created_at')]);

        return response()->json([
            'message' => 'Dokumen tambahan berhasil ditambahkan.',
            'claim' => $this->transformClaim($claimFile, $this->mandatoryDocsForClaim($claimFile)),
        ]);
    }

    public function removeDocument(Request $request, ClaimFile $claimFile, ClaimFileChecklist $checklistItem): JsonResponse
    {
        $this->authorizeClaim($request, $claimFile);

        abort_if(
            (int) $checklistItem->claim_files_id !== (int) $claimFile->claim_files_id,
            404,
            'Item checklist tidak ditemukan pada berkas ini.'
        );

        if (in_array($claimFile->status, ['terkumpul', 'terverifikasi'], true)) {
            return response()->json([
                'message' => 'Berkas sudah dikumpulkan atau diverifikasi, dokumen tidak dapat dihapus.',
            ], 422);
        }

        $mandatoryDocs = $this->mandatoryDocsForClaim($claimFile);
        $isMandatory = $checklistItem->checklist_id !== null
            && $mandatoryDocs->contains('checklist_id', $checklistItem->checklist_id);

        if ($isMandatory) {
            return response()->json([
                'message' => 'Dokumen wajib tidak dapat dihapus.',
            ], 422);
        }

        $docName = $checklistItem->document_name;

        DB::transaction(function () use ($claimFile, $checklistItem) {
            $checklistItem->delete();
            $claimFile->unsetRelation('checklists');
            $this->recalculateStatus($claimFile);
            $claimFile->save();
        });

        $claimFile->load(['unit', 'checklists', 'feedbacks' => fn($q) => $q->latest('created_at')]);

        return response()->json([
            'message' => "Dokumen tambahan \"{$docName}\" berhasil dihapus.",
            'claim' => $this->transformClaim($claimFile, $mandatoryDocs),
        ]);
    }

    public function submit(Request $request, ClaimFile $claimFile): JsonResponse
    {
        $this->authorizeClaim($request, $claimFile);

        if (in_array($claimFile->status, ['terkumpul', 'terverifikasi'], true)) {
            return response()->json([
                'message' => 'Berkas ini sudah dikumpulkan atau diverifikasi.',
            ], 422);
        }

        if (trim((string) $claimFile->no_sep) === '') {
            return response()->json([
                'message' => 'Nomor SEP wajib diisi sebelum berkas dapat dikumpulkan ke Casemix.',
            ], 422);
        }

        $validated = $request->validate([
            'reasons' => ['nullable', 'array'],
            'reasons.*.checklist_item_id' => ['nullable', 'integer'],
            'reasons.*.checklist_id' => ['nullable', 'integer'],
            'reasons.*.document_name' => ['required_with:reasons', 'string', 'max:150'],
            'reasons.*.missing_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $incomingReasons = $validated['reasons'] ?? [];

        // Sinkronkan alasan/komentar terbaru jika user langsung menekan Kumpulkan sebelum debounce selesai
        if (! empty($incomingReasons)) {
            DB::transaction(function () use ($claimFile, $incomingReasons, $user) {
                foreach ($incomingReasons as $row) {
                    $item = null;
                    if (! empty($row['checklist_item_id'])) {
                        $item = ClaimFileChecklist::query()
                            ->where('claim_files_id', $claimFile->claim_files_id)
                            ->where('checklist_item_id', (int) $row['checklist_item_id'])
                            ->first();
                    }
                    if (! $item && ! empty($row['checklist_id'])) {
                        $item = ClaimFileChecklist::query()
                            ->where('claim_files_id', $claimFile->claim_files_id)
                            ->where('checklist_id', (int) $row['checklist_id'])
                            ->first();
                    }
                    if (! $item) {
                        $item = new ClaimFileChecklist([
                            'claim_files_id' => $claimFile->claim_files_id,
                            'checklist_id' => $row['checklist_id'] ?? null,
                            'document_name' => $row['document_name'],
                            'is_custom' => empty($row['checklist_id']),
                            'is_checked' => false,
                        ]);
                    }
                    if (! $item->is_checked) {
                        $reasonText = trim((string) ($row['missing_reason'] ?? ''));
                        $item->missing_reason = $reasonText !== '' ? $reasonText : null;
                        $item->updated_by = $user->user_id;
                        $item->save();
                    }
                }
            });
        }

        $claimFile->unsetRelation('checklists');
        $claimFile->load(['unit', 'checklists']);
        $mandatoryDocs = $this->mandatoryDocsForClaim($claimFile);
        $transformed = $this->transformClaim($claimFile, $mandatoryDocs);

        $uncheckedDocs = collect($transformed['docs'])->where('is_checked', false);
        $missingWithoutReason = $uncheckedDocs->filter(
            fn(array $doc) => trim((string) ($doc['missing_reason'] ?? '')) === ''
        )->values();

        if ($missingWithoutReason->isNotEmpty()) {
            $names = $missingWithoutReason->pluck('document_name')->implode(', ');

            return response()->json([
                'message' => "Wajib mengisi komentar/alasan untuk dokumen yang belum lengkap: {$names}.",
            ], 422);
        }

        $oldStatus = $claimFile->status;
        $hasIncompleteWithReason = $uncheckedDocs->isNotEmpty();
        $incompleteSummary = $uncheckedDocs
            ->map(fn(array $doc) => "{$doc['document_name']} (" . trim((string) $doc['missing_reason']) . ')')
            ->implode('; ');

        DB::transaction(function () use ($claimFile, $user, $oldStatus, $hasIncompleteWithReason, $incompleteSummary) {
            $claimFile->status = 'terkumpul';
            $claimFile->submitted_by = $user->user_id;
            $claimFile->submitted_at = now();

            if ($hasIncompleteWithReason) {
                $claimFile->general_note = "Dikumpulkan dengan catatan kekurangan: {$incompleteSummary}";
            }

            $claimFile->save();

            AuditLog::create([
                'claim_files_id' => $claimFile->claim_files_id,
                'user_id' => $user->user_id,
                'action' => $hasIncompleteWithReason ? 'submitted_with_notes' : 'submitted',
                'old_value' => $oldStatus,
                'new_value' => $hasIncompleteWithReason ? "terkumpul (catatan: {$incompleteSummary})" : 'terkumpul',
            ]);

            $unitName = $claimFile->unit?->unit_name ?? 'Unit';
            $isResubmission = $oldStatus === 'perlu_revisi';
            $alertType = $isResubmission ? 'resubmitted' : 'submitted';
            $notifTitle = $isResubmission
                ? "Revisi Masuk — {$unitName}"
                : ($hasIncompleteWithReason ? "Berkas Masuk (Catatan) — {$unitName}" : "Berkas Masuk — {$unitName}");
            $notifMessage = $hasIncompleteWithReason
                ? "{$claimFile->patient_name} (RM: {$claimFile->no_rm}) dikumpulkan oleh {$unitName} dengan berkas belum lengkap. Catatan: {$incompleteSummary}"
                : ($isResubmission
                    ? "Perbaikan berkas {$claimFile->patient_name} (RM: {$claimFile->no_rm}) telah dikirim ulang oleh {$unitName} untuk diperiksa kembali."
                    : "{$claimFile->patient_name} (RM: {$claimFile->no_rm}) telah dikumpulkan oleh {$unitName} dan siap diperiksa.");

            $recipients = User::query()
                ->where('is_active', true)
                ->whereIn('role_name', [User::ROLE_ADMIN_CASEMIX, User::ROLE_SUPER_ADMIN])
                ->get(['user_id']);

            foreach ($recipients as $recipient) {
                Notification::create([
                    'claim_files_id' => $claimFile->claim_files_id,
                    'recipient_id' => $recipient->user_id,
                    'alert_type' => $alertType,
                    'title' => $notifTitle,
                    'message' => $notifMessage,
                    'is_read' => false,
                ]);
            }
        });

        $claimFile->load(['unit', 'checklists', 'feedbacks' => fn($q) => $q->latest('created_at')]);

        $responseMsg = $hasIncompleteWithReason
            ? "Berkas {$claimFile->patient_name} berhasil dikumpulkan ke Casemix dengan catatan kekurangan dokumen."
            : "Berkas {$claimFile->patient_name} berhasil dikumpulkan ke Casemix.";

        return response()->json([
            'message' => $responseMsg,
            'claim' => $this->transformClaim($claimFile, $mandatoryDocs),
        ]);
    }

    private function resolveUnit($user): ?Unit
    {
        if ($user?->unit) {
            return $user->unit;
        }

        // Fallback for super_admin previewing unit.berkas
        return Unit::query()->where('unit_code', 'POLI-JANTUNG')->first();
    }

    private function authorizeClaim(Request $request, ClaimFile $claimFile): void
    {
        $user = $request->user();

        if ($user->hasRole('super_admin')) {
            return;
        }

        abort_if((int) $claimFile->unit_id !== (int) $user->unit_id, 403, 'Anda tidak memiliki akses ke berkas unit ini.');
    }

    private function mandatoryDocsForClaim(ClaimFile $claimFile)
    {
        $unitType = $claimFile->unit?->unit_type ?? 'rawat_jalan';

        return MasterChecklist::query()
            ->where('is_active', true)
            ->where('is_mandatory', true)
            ->where(function ($query) use ($unitType) {
                $query->where('unit_type', $unitType)
                    ->orWhere('unit_type', 'all');
            })
            ->orderBy('checklist_id')
            ->get();
    }

    private function recalculateStatus(ClaimFile $claimFile): void
    {
        // Status yang hanya diubah lewat aksi submit / verifikasi / revisi
        if (in_array($claimFile->status, ['terverifikasi', 'terkumpul', 'perlu_revisi'], true)) {
            return;
        }

        if (trim((string) $claimFile->no_sep) === '') {
            $claimFile->status = 'menunggu_sep';

            return;
        }

        // Gunakan nilai enum DB yang valid; label 'Siap Kumpul' dihitung di mapStatusLabel()
        $claimFile->status = 'belum_lengkap';
    }

    private function buildDocsArray(ClaimFile $claimFile, $mandatoryDocs): array
    {
        $items = $claimFile->checklists ?? collect();
        $byMasterId = $items->whereNotNull('checklist_id')->keyBy('checklist_id');
        $docs = [];

        foreach ($mandatoryDocs as $masterDoc) {
            $existing = $byMasterId->get($masterDoc->checklist_id);
            $docs[] = [
                'checklist_item_id' => $existing?->checklist_item_id,
                'checklist_id' => $masterDoc->checklist_id,
                'document_name' => $existing?->document_name ?? $masterDoc->document_name,
                'is_mandatory' => true,
                'is_checked' => (bool) ($existing?->is_checked ?? false),
                'missing_reason' => (string) ($existing?->missing_reason ?? ''),
            ];
        }

        foreach ($items as $item) {
            $alreadyIncluded = $item->checklist_id && collect($docs)->contains('checklist_id', $item->checklist_id);
            if ($alreadyIncluded) {
                continue;
            }

            $docs[] = [
                'checklist_item_id' => $item->checklist_item_id,
                'checklist_id' => $item->checklist_id,
                'document_name' => $item->document_name,
                'is_mandatory' => false,
                'is_checked' => (bool) $item->is_checked,
                'missing_reason' => (string) ($item->missing_reason ?? ''),
            ];
        }

        return $docs;
    }

    private function mapStatusLabel(ClaimFile $claimFile, array $docs): string
    {
        $raw = strtolower((string) $claimFile->status);

        if ($raw === 'terverifikasi') {
            return 'Terverifikasi';
        }

        if ($raw === 'terkumpul') {
            return 'Terkumpul';
        }

        if ($raw === 'perlu_revisi') {
            return 'Perlu Revisi';
        }

        if (trim((string) $claimFile->no_sep) === '' || $raw === 'menunggu_sep') {
            return 'Menunggu SEP';
        }

        $allChecked = count($docs) > 0 && collect($docs)->every(fn(array $d) => $d['is_checked']);

        if ($allChecked) {
            return 'Siap Kumpul';
        }

        return 'Belum Lengkap';
    }

    private function transformClaim(ClaimFile $claimFile, $mandatoryDocs): array
    {
        $docs = $this->buildDocsArray($claimFile, $mandatoryDocs);
        $latestFeedback = $claimFile->feedbacks?->first()?->message
            ?? ($claimFile->status === 'perlu_revisi' ? (string) ($claimFile->general_note ?? '') : '');

        return [
            'id' => $claimFile->claim_files_id,
            'visit_id' => $claimFile->visit_id,
            'no_rm' => $claimFile->no_rm,
            'nama' => $claimFile->patient_name,
            'unit' => $claimFile->unit?->unit_name ?? 'Poliklinik Jantung',
            'unit_type' => $claimFile->unit?->unit_type ?? 'rawat_jalan',
            'tanggal' => $claimFile->service_date?->format('Y-m-d') ?? '',
            'no_sep' => (string) ($claimFile->no_sep ?? ''),
            'guarantor' => (string) ($claimFile->guarantor_name ?? 'BPJS Kesehatan'),
            'raw_status' => $claimFile->status,
            'status' => $this->mapStatusLabel($claimFile, $docs),
            'waktu_terima' => $claimFile->received_at?->format('d/m/Y H:i'),
            'feedback' => (string) $latestFeedback,
            'docs' => $docs,
        ];
    }
}
