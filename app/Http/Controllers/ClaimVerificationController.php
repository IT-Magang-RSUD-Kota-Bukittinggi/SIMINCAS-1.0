<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClaimFeedback;
use App\Models\ClaimFile;
use App\Models\ClaimFileChecklist;
use App\Models\MasterChecklist;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClaimVerificationController extends Controller
{
    public function verify(Request $request, ClaimFile $claimFile): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:verified,terverifikasi,revision_needed,perlu_revisi,save'],
            'no_sep' => ['nullable', 'string', 'max:50'],
            'mark_received' => ['nullable'],
            'general_note' => ['nullable', 'string', 'max:1000'],
            'checklist' => ['nullable', 'array'],
            'checklist.*.checklist_item_id' => ['nullable', 'integer'],
            'checklist.*.checklist_id' => ['nullable', 'integer'],
            'checklist.*.name' => ['nullable', 'string', 'max:150'],
            'checklist.*.checked' => ['nullable'],
            'checklist.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $decisionRaw = strtolower($validated['decision']);
        $isRevision = in_array($decisionRaw, ['revision_needed', 'perlu_revisi'], true);
        $isVerify = in_array($decisionRaw, ['verified', 'terverifikasi'], true);

        $noSep = trim((string) ($validated['no_sep'] ?? $claimFile->no_sep ?? ''));
        $generalNote = trim((string) ($validated['general_note'] ?? ''));
        $markReceived = $request->boolean('mark_received');

        if ($isRevision && $generalNote === '') {
            return back()
                ->withInput()
                ->with('error', 'Catatan / umpan balik wajib diisi saat mengembalikan berkas (Perlu Revisi).');
        }

        if ($isVerify && $noSep === '') {
            return back()
                ->withInput()
                ->with('error', 'Nomor SEP wajib diisi sebelum berkas dapat diverifikasi.');
        }

        $claimFile->load(['unit', 'checklists']);
        $oldStatus = $claimFile->status;

        $checklistPayload = $validated['checklist'] ?? [];

        // Cek kelengkapan dokumen sebelum verifikasi jika ada item checklist
        if ($isVerify) {
            $missingCount = 0;

            if (! empty($checklistPayload)) {
                foreach ($checklistPayload as $row) {
                    if (empty($row['checked'])) {
                        $missingCount++;
                    }
                }
            } else {
                $missingCount = $this->countMissingDocuments($claimFile);
            }

            if ($missingCount > 0) {
                return back()
                    ->withInput()
                    ->with('error', "Verifikasi ditolak. Masih ada {$missingCount} dokumen checklist yang belum lengkap.");
            }
        }

        DB::transaction(function () use (
            $claimFile,
            $user,
            $oldStatus,
            $noSep,
            $generalNote,
            $markReceived,
            $checklistPayload,
            $isRevision,
            $isVerify
        ) {
            // 1. Sinkronkan item checklist dari form modal
            foreach ($checklistPayload as $row) {
                $itemId = ! empty($row['checklist_item_id']) ? (int) $row['checklist_item_id'] : null;
                $masterId = ! empty($row['checklist_id']) ? (int) $row['checklist_id'] : null;
                $docName = trim((string) ($row['name'] ?? ''));
                $isChecked = ! empty($row['checked']);
                $note = $isChecked ? null : (trim((string) ($row['note'] ?? '')) ?: null);

                $item = null;
                if ($itemId) {
                    $item = ClaimFileChecklist::query()
                        ->where('claim_files_id', $claimFile->claim_files_id)
                        ->where('checklist_item_id', $itemId)
                        ->first();
                }

                if (! $item && $masterId) {
                    $item = ClaimFileChecklist::query()
                        ->where('claim_files_id', $claimFile->claim_files_id)
                        ->where('checklist_id', $masterId)
                        ->first();
                }

                if (! $item && $docName === '') {
                    continue;
                }

                if (! $item) {
                    $item = new ClaimFileChecklist([
                        'claim_files_id' => $claimFile->claim_files_id,
                        'checklist_id' => $masterId,
                        'document_name' => $docName,
                        'is_custom' => $masterId === null,
                    ]);
                } elseif ($docName !== '') {
                    $item->document_name = $docName;
                }

                $item->is_checked = $isChecked;
                $item->missing_reason = $note;
                $item->updated_by = $user->user_id;
                $item->save();
            }

            // 2. Update metadata utama berkas
            $claimFile->no_sep = $noSep !== '' ? $noSep : null;
            $claimFile->general_note = $generalNote !== '' ? $generalNote : null;

            if ($markReceived && ! $claimFile->received_at) {
                $claimFile->received_by = $user->user_id;
                $claimFile->received_at = now();
            }

            if ($isRevision) {
                $claimFile->status = 'perlu_revisi';
                $claimFile->verified_by = null;
                $claimFile->verified_at = null;
            } elseif ($isVerify) {
                $claimFile->status = 'terverifikasi';
                $claimFile->verified_by = $user->user_id;
                $claimFile->verified_at = now();
                if (! $claimFile->received_at) {
                    $claimFile->received_by = $user->user_id;
                    $claimFile->received_at = now();
                }
            } elseif ($claimFile->no_sep === null) {
                $claimFile->status = 'menunggu_sep';
            } elseif ($claimFile->status === 'menunggu_sep') {
                $claimFile->status = 'belum_lengkap';
            }

            $claimFile->save();

            // 3. Feedback & notifikasi ke unit terkait
            if ($isRevision) {
                ClaimFeedback::create([
                    'claim_files_id' => $claimFile->claim_files_id,
                    'sender_id' => $user->user_id,
                    'message' => $generalNote,
                ]);

                AuditLog::create([
                    'claim_files_id' => $claimFile->claim_files_id,
                    'user_id' => $user->user_id,
                    'action' => 'revision_requested',
                    'old_value' => $oldStatus,
                    'new_value' => 'perlu_revisi: ' . $generalNote,
                ]);

                $this->notifyUnitUsers(
                    $claimFile,
                    'revision_needed',
                    "Perlu Revisi — {$claimFile->patient_name}",
                    $generalNote
                );
            } elseif ($isVerify) {
                AuditLog::create([
                    'claim_files_id' => $claimFile->claim_files_id,
                    'user_id' => $user->user_id,
                    'action' => 'verified',
                    'old_value' => $oldStatus,
                    'new_value' => 'terverifikasi',
                ]);

                $this->notifyUnitUsers(
                    $claimFile,
                    'verified',
                    "Terverifikasi — {$claimFile->patient_name}",
                    "Berkas {$claimFile->patient_name} (RM: {$claimFile->no_rm}) telah diverifikasi oleh {$user->full_name}."
                );
            }
        });

        $message = match (true) {
            $isRevision => "Umpan balik revisi untuk {$claimFile->patient_name} berhasil dikirim ke {$claimFile->unit?->unit_name}.",
            $isVerify => "Berkas {$claimFile->patient_name} berhasil diverifikasi (Selesai).",
            default => "Perubahan berkas {$claimFile->patient_name} berhasil disimpan.",
        };

        return back()->with('success', $message);
    }

    private function countMissingDocuments(ClaimFile $claimFile): int
    {
        $unitType = $claimFile->unit?->unit_type ?? 'rawat_jalan';

        $mandatoryIds = MasterChecklist::query()
            ->where('is_active', true)
            ->where('is_mandatory', true)
            ->where(function ($query) use ($unitType) {
                $query->where('unit_type', $unitType)
                    ->orWhere('unit_type', 'all');
            })
            ->pluck('checklist_id');

        $existing = $claimFile->checklists ?? collect();
        $missing = 0;

        foreach ($mandatoryIds as $masterId) {
            $item = $existing->firstWhere('checklist_id', $masterId);
            if (! $item || ! $item->is_checked) {
                $missing++;
            }
        }

        foreach ($existing as $item) {
            if (! $item->is_checked && ! $mandatoryIds->contains($item->checklist_id)) {
                $missing++;
            }
        }

        return $missing;
    }

    private function notifyUnitUsers(ClaimFile $claimFile, string $alertType, string $title, string $message): void
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->where('role_name', User::ROLE_ADMIN_UNIT)
            ->where('unit_id', $claimFile->unit_id)
            ->get(['user_id']);

        foreach ($recipients as $recipient) {
            Notification::create([
                'claim_files_id' => $claimFile->claim_files_id,
                'recipient_id' => $recipient->user_id,
                'alert_type' => $alertType,
                'title' => $title,
                'message' => $message,
                'is_read' => false,
            ]);
        }
    }
}
