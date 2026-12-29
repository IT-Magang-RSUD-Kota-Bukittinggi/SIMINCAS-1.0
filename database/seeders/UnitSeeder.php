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
                'unit_code' => 'UNIT-RAJ-01',
                'simrs_unit_code' => 'SIMRS-RAJ',
                'unit_name' => 'Poli Rawat Jalan',
                'unit_type' => 'rawat_jalan',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-RAN-01',
                'simrs_unit_code' => 'SIMRS-RAN',
                'unit_name' => 'Rawat Inap (Ranap)',
                'unit_type' => 'rawat_inap',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-IGD-01',
                'simrs_unit_code' => 'SIMRS-IGD',
                'unit_name' => 'Instalasi Gawat Darurat (IGD)',
                'unit_type' => 'igd',
                'is_active' => true,
            ],
            [
                'unit_code' => 'UNIT-CSX-01',
                'simrs_unit_code' => 'SIMRS-CSX',
                'unit_name' => 'Unit Casemix / JKN',
                'unit_type' => 'casemix',
                'is_active' => true,
            ],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['unit_code' => $unit['unit_code']],
                $unit
            );
        }
    }
}