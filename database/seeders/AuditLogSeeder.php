<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\ClaimFile;
use App\Models\User;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $claim = ClaimFile::where('visit_id', 'VIS-20261229-0003')->first();
        $casemixId = User::where('username', 'casemix')->value('user_id');
        $superAdminId = User::where('username', 'superadmin')->value('user_id');

        if ($claim && $casemixId) {
            AuditLog::firstOrCreate(
                [
                    'claim_files_id' => $claim->claim_files_id,
                    'user_id' => $casemixId,
                    'action' => 'verify_claim',
                ],
                [
                    'old_value' => json_encode(['status' => 'received']),
                    'new_value' => json_encode(['status' => 'verified']),
                    'created_at' => now()->subHours(2),
                ]
            );
        }

        if ($superAdminId) {
            AuditLog::firstOrCreate(
                [
                    'claim_files_id' => null,
                    'user_id' => $superAdminId,
                    'action' => 'seed_master_data',
                ],
                [
                    'old_value' => null,
                    'new_value' => json_encode(['source' => 'AuditLogSeeder']),
                    'created_at' => now()->subHour(),
                ]
            );
        }
    }
}