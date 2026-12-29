<?php

namespace Database\Seeders;

use App\Models\ClaimFile;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $claimRev = ClaimFile::where('visit_id', 'VIS-20261229-0002')->first()
            ?? ClaimFile::where('status', 'revision_needed')->first()
            ?? ClaimFile::first();

        $claimSub = ClaimFile::where('visit_id', 'VIS-20261229-0001')->first()
            ?? ClaimFile::where('status', 'submitted')->first()
            ?? ClaimFile::first();

        $adminUnitId = User::where('username', 'admin_ranap')->value('user_id')
            ?? $claimRev?->submitted_by
            ?? User::where('role_name', User::ROLE_ADMIN_UNIT)->value('user_id');

        $casemixId = User::where('username', 'casemix')->value('user_id')
            ?? User::where('role_name', User::ROLE_ADMIN_CASEMIX)->value('user_id');

        if ($claimRev && $adminUnitId) {
            Notification::firstOrCreate(
                [
                    'claim_files_id' => $claimRev->claim_files_id,
                    'recipient_id' => $adminUnitId,
                    'alert_type' => 'revision_needed',
                ],
                [
                    'title' => 'Berkas Memerlukan Revisi',
                    'message' => "Berkas {$claimRev->visit_id} ({$claimRev->patient_name}) dikembalikan oleh Casemix.",
                    'is_read' => false,
                    'created_at' => now()->subHours(17),
                ]
            );
        } else {
            $this->command?->warn('NotificationSeeder: notifikasi revision_needed dilewati (claim atau admin_unit tidak ada).');
        }

        if ($claimSub && $casemixId) {
            Notification::firstOrCreate(
                [
                    'claim_files_id' => $claimSub->claim_files_id,
                    'recipient_id' => $casemixId,
                    'alert_type' => 'claim_submitted',
                ],
                [
                    'title' => 'Berkas Baru Diajukan',
                    'message' => "Berkas {$claimSub->visit_id} ({$claimSub->patient_name}) masuk antrean verifikasi.",
                    'is_read' => false,
                    'created_at' => now()->subHours(5),
                ]
            );
        } else {
            $this->command?->warn('NotificationSeeder: notifikasi claim_submitted dilewati (claim atau admin_casemix tidak ada).');
        }
    }
}