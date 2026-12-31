<?php

namespace Database\Seeders;

use App\Models\ClaimFile;
use App\Models\ClaimFileChecklist;
use App\Models\MasterChecklist;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PatientVisitDemoSeeder extends Seeder
{
    /**
     * Membuat 5 kunjungan demo untuk setiap unit pelayanan aktif.
     * Seeder aman dijalankan berulang kali karena memakai updateOrCreate.
     */
    public function run(): void
    {
        $casemixId = User::where('username', 'casemix')->value('user_id');

        $units = Unit::query()
            ->where('is_active', true)
            ->whereIn('unit_type', ['rawat_jalan', 'rawat_inap', 'igd'])
            ->orderBy('unit_id')
            ->get();

        if ($units->isEmpty()) {
            $this->command?->warn('Tidak ditemukan unit pelayanan aktif. Jalankan UnitSeeder terlebih dahulu.');
            return;
        }

        $patientNames = [
            'Andi Saputra',
            'Siti Rahmawati',
            'Budi Santoso',
            'Dewi Anggraini',
            'Ahmad Fauzi',
            'Nurul Hidayah',
            'Rizky Pratama',
            'Maya Puspitasari',
            'Fajar Ramadhan',
            'Intan Permata',
            'Rudi Hartono',
            'Fitri Handayani',
            'Dimas Setiawan',
            'Lina Marlina',
            'Agus Kurniawan',
        ];

        $statuses = [
            'menunggu_sep',
            'belum_lengkap',
            'terkumpul',
            'perlu_revisi',
            'terverifikasi',
        ];

        $createdCount = 0;

        DB::transaction(function () use (
            $units,
            $patientNames,
            $statuses,
            $casemixId,
            &$createdCount
        ) {
            foreach ($units as $unitIndex => $unit) {
                $unitAdminId = User::query()
                    ->where('unit_id', $unit->unit_id)
                    ->where('role_name', User::ROLE_ADMIN_UNIT)
                    ->value('user_id');

                // Checklist mengikuti jenis unit, bukan nama unit.
                $masterChecklists = MasterChecklist::query()
                    ->where('unit_type', $unit->unit_type)
                    ->where('is_active', true)
                    ->orderBy('checklist_id')
                    ->get();

                if ($masterChecklists->isEmpty()) {
                    $this->command?->warn(
                        "Tidak ada master checklist aktif untuk {$unit->unit_name} ({$unit->unit_type})."
                    );
                    continue;
                }

                for ($visitIndex = 0; $visitIndex < count($statuses); $visitIndex++) {
                    $status = $statuses[$visitIndex];

                    // Sebaran tanggal deterministik selama 60 hari terakhir.
                    $daysAgo = (($unitIndex * 7) + ($visitIndex * 11)) % 61;
                    $serviceDate = now()->subDays($daysAgo)->startOfDay();
                    $submittedAt = $serviceDate->copy()->setTime(10 + ($visitIndex % 6), 15);
                    $receivedAt = $submittedAt->copy()->addHours(2);
                    $verifiedAt = $receivedAt->copy()->addHours(1);

                    $sequence = ($unitIndex * 100) + $visitIndex + 1;
                    $visitId = sprintf(
                        'DUMMY-%s-%s-%03d',
                        strtoupper(str_replace(['UNIT-', 'POLI-'], '', $unit->unit_code)),
                        $serviceDate->format('Ymd'),
                        $visitIndex + 1
                    );

                    $isWaitingSep = $status === 'menunggu_sep';
                    $hasBeenSubmitted = ! in_array($status, ['menunggu_sep'], true);
                    $hasBeenReceived = in_array($status, ['perlu_revisi', 'terverifikasi'], true);
                    $isVerified = $status === 'terverifikasi';

                    $claim = ClaimFile::updateOrCreate(
                        ['visit_id' => $visitId],
                        [
                            'unit_id' => $unit->unit_id,
                            'no_rm' => sprintf('00-%02d-%04d', ($unitIndex % 99) + 1, $sequence),
                            'patient_name' => $patientNames[$sequence % count($patientNames)],
                            'no_sep' => $isWaitingSep
                                ? null
                                : sprintf('0301R%sV%06d', $serviceDate->format('ymd'), $sequence),
                            'guarantor_name' => 'BPJS Kesehatan',
                            'service_date' => $serviceDate->toDateString(),
                            'status' => $status,
                            'general_note' => match ($status) {
                                'menunggu_sep' => 'Menunggu penerbitan SEP dari sistem penjamin.',
                                'belum_lengkap' => 'Masih terdapat checklist wajib yang belum dilengkapi unit.',
                                'terkumpul' => 'Berkas telah dikumpulkan dan menunggu pemeriksaan Casemix.',
                                'perlu_revisi' => 'Berkas dikembalikan untuk perbaikan dokumen.',
                                'terverifikasi' => 'Berkas telah diperiksa dan diverifikasi Casemix.',
                            },
                            'submitted_by' => $hasBeenSubmitted ? $unitAdminId : null,
                            'submitted_at' => $hasBeenSubmitted ? $submittedAt : null,
                            'received_by' => $hasBeenReceived ? $casemixId : null,
                            'received_at' => $hasBeenReceived ? $receivedAt : null,
                            'verified_by' => $isVerified ? $casemixId : null,
                            'verified_at' => $isVerified ? $verifiedAt : null,
                            'simrs_synced_at' => $serviceDate->copy()->setTime(8, 0),
                        ]
                    );

                    foreach ($masterChecklists as $checklistIndex => $master) {
                        $isChecked = match ($status) {
                            // SEP belum terbit; dokumen lain bervariasi.
                            'menunggu_sep' => ! str_contains(
                                mb_strtolower($master->document_name),
                                'sep'
                            ) && ($checklistIndex % 2 === 0),

                            // Satu atau lebih checklist wajib sengaja belum dicentang.
                            'belum_lengkap' => $master->is_mandatory
                                ? $checklistIndex !== 0
                                : ($checklistIndex % 2 === 0),

                            // Sudah lengkap dikumpulkan.
                            'terkumpul' => (bool) $master->is_mandatory
                                || ($checklistIndex % 2 === 0),

                            // Ada item wajib yang perlu diperbaiki.
                            'perlu_revisi' => $master->is_mandatory
                                ? $checklistIndex !== 0
                                : ($checklistIndex % 2 === 0),

                            // Semua checklist wajib lengkap.
                            'terverifikasi' => (bool) $master->is_mandatory
                                || ($checklistIndex % 2 === 0),

                            default => false,
                        };

                        ClaimFileChecklist::updateOrCreate(
                            [
                                'claim_files_id' => $claim->claim_files_id,
                                'checklist_id' => $master->checklist_id,
                            ],
                            [
                                'document_name' => $master->document_name,
                                'is_custom' => false,
                                'is_checked' => $isChecked,
                                'missing_reason' => $isChecked
                                    ? null
                                    : match ($status) {
                                        'menunggu_sep' => 'Menunggu SEP atau dokumen pendukung.',
                                        'perlu_revisi' => 'Perlu perbaikan sesuai catatan Casemix.',
                                        default => 'Dokumen belum diterima atau belum lengkap.',
                                    },
                                'updated_by' => $hasBeenReceived ? $casemixId : $unitAdminId,
                            ]
                        );
                    }

                    $createdCount++;
                }
            }
        });

        $this->command?->info(
            "Seeder kunjungan demo selesai: {$createdCount} kunjungan untuk {$units->count()} unit pelayanan."
        );
    }
}
