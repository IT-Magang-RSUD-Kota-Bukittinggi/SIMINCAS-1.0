<?php

namespace Database\Seeders;

use App\Models\ClaimFile;
use App\Models\ClaimFileChecklist;
use App\Models\MasterChecklist;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClaimFileChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $casemixId = User::where('username', 'casemix')->value('user_id');

        $mapping = [
            'VIS-20261229-0001' => 'rawat_jalan',
            'VIS-20261229-0002' => 'rawat_inap',
            'VIS-20261229-0003' => 'igd',
        ];

        foreach ($mapping as $visitId => $unitType) {
            $claim = ClaimFile::where('visit_id', $visitId)->first();
            if (! $claim) {
                continue;
            }

            $masters = MasterChecklist::where('unit_type', $unitType)
                ->where('is_active', true)
                ->get();

            foreach ($masters as $index => $master) {
                $isChecked = $claim->status === 'verified' ? true : ($index === 0);

                ClaimFileChecklist::updateOrCreate(
                    [
                        'claim_files_id' => $claim->claim_files_id,
                        'checklist_id' => $master->checklist_id,
                    ],
                    [
                        'document_name' => $master->document_name,
                        'is_custom' => false,
                        'is_checked' => $isChecked,
                        'missing_reason' => $isChecked ? null : 'Menunggu kelengkapan dokumen fisik.',
                        'updated_by' => $casemixId,
                    ]
                );
            }

            // Contoh item custom (checklist_id null)
            ClaimFileChecklist::firstOrCreate(
                [
                    'claim_files_id' => $claim->claim_files_id,
                    'checklist_id' => null,
                    'document_name' => 'Lembar Tambahan Verifikasi Internal',
                ],
                [
                    'is_custom' => true,
                    'is_checked' => $claim->status === 'verified',
                    'missing_reason' => null,
                    'updated_by' => $casemixId,
                ]
            );
        }
    }
}