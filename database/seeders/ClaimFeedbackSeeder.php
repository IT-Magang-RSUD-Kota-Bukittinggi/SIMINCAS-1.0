<?php

namespace Database\Seeders;

use App\Models\ClaimFeedback;
use App\Models\ClaimFile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClaimFeedbackSeeder extends Seeder
{
    public function run(): void
    {
        $claim = ClaimFile::where('visit_id', 'VIS-20261229-0002')->first()
            ?? ClaimFile::where('status', 'revision_needed')->first()
            ?? ClaimFile::first();

        $casemixId = User::where('username', 'casemix')->value('user_id')
            ?? User::where('role_name', User::ROLE_ADMIN_CASEMIX)->value('user_id');

        $adminUnitId = User::where('username', 'admin_ranap')->value('user_id')
            ?? $claim?->submitted_by
            ?? User::where('role_name', User::ROLE_ADMIN_UNIT)->value('user_id');

        if (! $claim) {
            $this->command?->warn('ClaimFeedbackSeeder dilewati: data claim_files belum ada.');
            return;
        }

        if (! $casemixId || ! $adminUnitId) {
            $this->command?->warn('ClaimFeedbackSeeder dilewati: user admin_casemix atau admin_unit belum ada.');
            return;
        }

        $feedbacks = [
            [
                'sender_id' => $casemixId,
                'message' => 'Resume medis pulang belum ada tanda tangan DPJP, mohon diperbaiki.',
                'created_at' => now()->subHours(17),
            ],
            [
                'sender_id' => $adminUnitId,
                'message' => 'Baik, sedang proses scan ulang dokumen yang sudah ditandatangani.',
                'created_at' => now()->subHours(15),
            ],
        ];

        foreach ($feedbacks as $fb) {
            ClaimFeedback::firstOrCreate(
                [
                    'claim_files_id' => $claim->claim_files_id,
                    'sender_id' => $fb['sender_id'],
                    'message' => $fb['message'],
                ],
                [
                    'created_at' => $fb['created_at'],
                ]
            );
        }
    }
}