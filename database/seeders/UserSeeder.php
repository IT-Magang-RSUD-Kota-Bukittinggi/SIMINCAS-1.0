<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $units = Unit::query()->pluck('unit_id', 'unit_code');

        $unitCodes = [
            'UNIT-RAN-02',
            'UNIT-RAN-03',
            'UNIT-RAN-04',
            'UNIT-RAN-05',
            'UNIT-NICU',
            'UNIT-ICU',
            'UNIT-VK',
            'UNIT-OK',
            'POLI-ANAK',
            'POLI-OBGYN',
            'POLI-INTERNE',
            'POLI-THT',
            'POLI-BEDAH',
            'POLI-PARU',
            'POLI-JIWA',
            'POLI-JANTUNG',
            'POLI-SARAF',
            'POLI-MATA',
            'IGD',
            'CSX',
        ];

        $users = [
            [
                'username' => 'superadmin',
                'unit_id' => null,
                'role_name' => User::ROLE_SUPER_ADMIN,
                'password_hash' => 'Password123!',
                'full_name' => 'Administrator IT / SIMRS',
                'is_active' => true,
            ],
        ];

        foreach ($unitCodes as $unitCode) {
            $slug = Str::of($unitCode)->lower()->replace('-', '_')->toString();
            $isCasemix = $unitCode === 'CSX';

            $users[] = [
                'username' => $isCasemix ? 'casemix' : "admin_{$slug}",
                'unit_id' => $units[$unitCode] ?? null,
                'role_name' => $isCasemix ? User::ROLE_ADMIN_CASEMIX : User::ROLE_ADMIN_UNIT,
                'password_hash' => 'Password123!',
                'full_name' => $isCasemix ? 'Admin Casemix / JKN' : "Admin {$unitCode}",
                'is_active' => true,
            ];
        }

        foreach ($users as $user) {
            User::updateOrCreate(
                ['username' => $user['username']],
                $user
            );
        }
    }
}
