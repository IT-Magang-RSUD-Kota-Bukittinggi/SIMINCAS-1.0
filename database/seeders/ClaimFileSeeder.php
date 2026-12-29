<?php

namespace Database\Seeders;

use App\Models\ClaimFile;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClaimFileSeeder extends Seeder
{
    public function run(): void
    {
        $poliId = Unit::where('unit_code', 'UNIT-RAJ-01')->value('unit_id')
            ?? Unit::where('unit_type', 'rawat_jalan')->value('unit_id')
            ?? Unit::value('unit_id');

        $ranapId = Unit::where('unit_code', 'UNIT-RAN-01')->value('unit_id')
            ?? Unit::where('unit_type', 'rawat_inap')->value('unit_id')
            ?? $poliId;

        $igdId = Unit::where('unit_code', 'UNIT-IGD-01')->value('unit_id')
            ?? Unit::where('unit_type', 'igd')->value('unit_id')
            ?? $poliId;

        $adminPoliId = User::where('username', 'admin_poli')->value('user_id')
            ?? User::where('role_name', 'admin_unit')->value('user_id');

        $adminRanapId = User::where('username', 'admin_ranap')->value('user_id')
            ?? $adminPoliId;

        $adminIgdId = User::where('username', 'admin_igd')->value('user_id')
            ?? $adminPoliId;

        $casemixId = User::where('username', 'casemix')->value('user_id')
            ?? User::where('role_name', 'admin_casemix')->value('user_id');

        $now = now();

        $claims = [
            [
                'visit_id' => 'VIS-20261229-0001',
                'unit_id' => $poliId,
                'no_rm' => '00-12-34-56',
                'patient_name' => 'Budi Santoso',
                'no_sep' => '0301R0011226V000101',
                'guarantor_name' => 'BPJS Kesehatan',
                'service_date' => '2026-12-28',
                'status' => 'terkumpul',
                'general_note' => 'Berkas rawat jalan lengkap, siap diterima Casemix.',
                'submitted_by' => $adminPoliId,
                'submitted_at' => $now->copy()->subHours(5),
                'received_by' => null,
                'received_at' => null,
                'verified_by' => null,
                'verified_at' => null,
                'simrs_synced_at' => $now->copy()->subHours(6),
            ],
            [
                'visit_id' => 'VIS-20261229-0002',
                'unit_id' => $ranapId,
                'no_rm' => '00-45-67-89',
                'patient_name' => 'Siti Rahmawati',
                'no_sep' => '0301R0011226V000102',
                'guarantor_name' => 'BPJS Kesehatan',
                'service_date' => '2026-12-27',
                'status' => 'perlu_revisi',
                'general_note' => 'Mohon lengkapi tanda tangan dokter pada resume pulang.',
                'submitted_by' => $adminRanapId,
                'submitted_at' => $now->copy()->subDay(),
                'received_by' => $casemixId,
                'received_at' => $now->copy()->subHours(18),
                'verified_by' => null,
                'verified_at' => null,
                'simrs_synced_at' => $now->copy()->subDay()->subHours(2),
            ],
            [
                'visit_id' => 'VIS-20261229-0003',
                'unit_id' => $igdId,
                'no_rm' => '00-78-90-12',
                'patient_name' => 'Ahmad Fauzi',
                'no_sep' => '0301R0011226V000103',
                'guarantor_name' => 'BPJS Kesehatan',
                'service_date' => '2026-12-29',
                'status' => 'terverifikasi',
                'general_note' => 'Sudah terverifikasi dan sesuai klaim.',
                'submitted_by' => $adminIgdId,
                'submitted_at' => $now->copy()->subHours(8),
                'received_by' => $casemixId,
                'received_at' => $now->copy()->subHours(4),
                'verified_by' => $casemixId,
                'verified_at' => $now->copy()->subHours(2),
                'simrs_synced_at' => $now->copy()->subHours(9),
            ],
        ];

        foreach ($claims as $claim) {
            if (! $claim['unit_id']) {
                $this->command?->warn("Skip {$claim['visit_id']}: unit_id tidak ditemukan.");
                continue;
            }

            ClaimFile::updateOrCreate(
                ['visit_id' => $claim['visit_id']],
                $claim
            );
        }
    }
}