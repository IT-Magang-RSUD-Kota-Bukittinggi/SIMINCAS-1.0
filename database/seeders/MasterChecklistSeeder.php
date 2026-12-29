<?php

namespace Database\Seeders;

use App\Models\MasterChecklist;
use App\Models\User;
use Illuminate\Database\Seeder;

class MasterChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::where('username', 'superadmin')->value('user_id');

        $checklists = [
            // Rawat Jalan
            ['unit_type' => 'rawat_jalan', 'document_name' => 'SEP (Surat Eligibilitas Peserta)', 'is_mandatory' => true],
            ['unit_type' => 'rawat_jalan', 'document_name' => 'Resume / Ringkasan Rawat Jalan', 'is_mandatory' => true],
            ['unit_type' => 'rawat_jalan', 'document_name' => 'Resep & Bukti Pelayanan Farmasi', 'is_mandatory' => true],
            ['unit_type' => 'rawat_jalan', 'document_name' => 'Hasil Penunjang (Lab / Radiologi)', 'is_mandatory' => false],

            // Rawat Inap
            ['unit_type' => 'rawat_inap', 'document_name' => 'SEP Rawat Inap', 'is_mandatory' => true],
            ['unit_type' => 'rawat_inap', 'document_name' => 'Resume Medis Pasien Pulang', 'is_mandatory' => true],
            ['unit_type' => 'rawat_inap', 'document_name' => 'SPRI / Surat Perintah Rawat Inap', 'is_mandatory' => true],
            ['unit_type' => 'rawat_inap', 'document_name' => 'Rincian Biaya Perawatan & Tindakan', 'is_mandatory' => true],

            // IGD
            ['unit_type' => 'igd', 'document_name' => 'SEP / Surat Keterangan Gawat Darurat', 'is_mandatory' => true],
            ['unit_type' => 'igd', 'document_name' => 'Catatan Triage & Observasi IGD', 'is_mandatory' => true],
            ['unit_type' => 'igd', 'document_name' => 'Lembar Tindakan & Pemakaian BHP', 'is_mandatory' => false],
        ];

        foreach ($checklists as $item) {
            MasterChecklist::firstOrCreate(
                [
                    'unit_type' => $item['unit_type'],
                    'document_name' => $item['document_name'],
                ],
                [
                    'is_mandatory' => $item['is_mandatory'],
                    'is_active' => true,
                    'created_by' => $creatorId,
                ]
            );
        }
    }
}