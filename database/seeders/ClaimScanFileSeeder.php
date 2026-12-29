<?php

namespace Database\Seeders;

use App\Models\ClaimFile;
use App\Models\ClaimScanFile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClaimScanFileSeeder extends Seeder
{
    public function run(): void
    {
        $claim = ClaimFile::where('visit_id', 'VIS-20261229-0001')->first()
            ?? ClaimFile::first();

        $uploaderId = User::where('username', 'admin_poli')->value('user_id')
            ?? $claim?->submitted_by
            ?? User::where('role_name', User::ROLE_ADMIN_UNIT)->value('user_id')
            ?? User::where('role_name', User::ROLE_ADMIN_CASEMIX)->value('user_id');

        if (! $claim) {
            $this->command?->warn('ClaimScanFileSeeder dilewati: data claim_files belum ada.');
            return;
        }

        if (! $uploaderId) {
            $this->command?->warn('ClaimScanFileSeeder dilewati: user uploader tidak ditemukan.');
            return;
        }

        $bucket = 'simincas-claims';
        $storageKey = "claims/{$claim->visit_id}/sep-0001.pdf";

        ClaimScanFile::firstOrCreate(
            [
                'storage_bucket' => $bucket,
                'storage_key' => $storageKey,
            ],
            [
                'claim_files_id' => $claim->claim_files_id,
                'verified_status' => 'pending',
                'doc_type' => 'SEP',
                'original_filename' => 'sep-0001.pdf',
                'mime_type' => 'application/pdf',
                'file_size_bytes' => 245760,
                'sha256_hash' => hash('sha256', $claim->visit_id . '-sep-0001.pdf'),
                'uploaded_by' => $uploaderId,
                'uploaded_at' => now()->subHours(5),
                'is_active' => true,
            ]
        );
    }
}