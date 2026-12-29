<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [
                'unit_code' => 'UNIT-RAN-02',
                'simrs_unit_code' => 'SIMRS-RAN-02',
                'unit_name' => 'Ranap Lantai 2 (VIP)',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-RAN-03',
                'simrs_unit_code' => 'SIMRS-RAN-03',
                'unit_name' => 'Ranap Lantai 3 (Paru)',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-RAN-04',
                'simrs_unit_code' => 'SIMRS-RAN-04',
                'unit_name' => 'Ranap Lantai 4 (Obgyn & Anak)',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-RAN-05',
                'simrs_unit_code' => 'SIMRS-RAN-05',
                'unit_name' => 'Ranap Lantai 5 (Interne)',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-NICU',
                'simrs_unit_code' => 'SIMRS-NICU',
                'unit_name' => 'NICU',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-ICU',
                'simrs_unit_code' => 'SIMRS-ICU',
                'unit_name' => 'ICU',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-VK',
                'simrs_unit_code' => 'SIMRS-VK',
                'unit_name' => 'Kamar Bersalin / VK',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-OK',
                'simrs_unit_code' => 'SIMRS-OK',
                'unit_name' => 'Kamar Operasi / OK',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-ANAK',
                'simrs_unit_code' => 'SIMRS-ANAK',
                'unit_name' => 'Poliklinik Anak',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-OBGYN',
                'simrs_unit_code' => 'SIMRS-OBGYN',
                'unit_name' => 'Poliklinik Obgyn',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-INTERNE',
                'simrs_unit_code' => 'SIMRS-INTERNE',
                'unit_name' => 'Poliklinik Interne',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-THT',
                'simrs_unit_code' => 'SIMRS-THT',
                'unit_name' => 'Poliklinik THT',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-BEDAH',
                'simrs_unit_code' => 'SIMRS-BEDAH',
                'unit_name' => 'Poliklinik Bedah',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-PARU',
                'simrs_unit_code' => 'SIMRS-PARU',
                'unit_name' => 'Poliklinik Paru',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-JIWA',
                'simrs_unit_code' => 'SIMRS-JIWA',
                'unit_name' => 'Poliklinik Jiwa',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'POLI-JANTUNG',
                'simrs_unit_code' => 'SIMRS-JANTUNG',
                'unit_name' => 'Poliklinik Jantung',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,    
            ],
            [
                'unit_code' => 'POLI-SARAF',
                'simrs_unit_code' => 'SIMRS-SARAF',
                'unit_name' => 'Poliklinik Saraf',
                'unit_type' => 'rawat_jalan',
                'is_active' => true, 
            ],
            [
                'unit_code' => 'POLI-MATA',
                'simrs_unit_code' => 'SIMRS-MATA',
                'unit_name' => 'Poliklinik Mata',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'IGD',
                'simrs_unit_code' => 'SIMRS-IGD',
                'unit_name' => 'Instalasi Gawat Darurat',
                'unit_type' => 'igd',
                'is_active' => true,
            ],
            [
                'unit_code' => 'CSX',
                'simrs_unit_code' => 'SIMRS-CSX',
                'unit_name' => 'Unit Casemix / JKN',
                'unit_type' => 'casemix',
                'is_active' => true,
            ]
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['unit_code' => $unit['unit_code']],
                $unit
            );
        }
    }
}