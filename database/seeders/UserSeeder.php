<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $poliId = Unit::where('unit_code', 'UNIT-RAJ-01')->value('unit_id');
        $ranapId = Unit::where('unit_code', 'UNIT-RAN-01')->value('unit_id');
        $igdId = Unit::where('unit_code', 'UNIT-IGD-01')->value('unit_id');
        $casemixId = Unit::where('unit_code', 'UNIT-CSX-01')->value('unit_id');

        $users = [
            [
                'username' => 'superadmin',
                'unit_id' => null,
                'role_name' => User::ROLE_SUPER_ADMIN,
                'password_hash' => 'Password123!',
                'full_name' => 'Administrator IT / SIMRS',
                'is_active' => true,
            ],
            [
                'username' => 'casemix',
                'unit_id' => $casemixId,
                'role_name' => User::ROLE_ADMIN_CASEMIX,
                'password_hash' => 'Password123!',
                'full_name' => 'Admin Casemix RSUD',
                'is_active' => true,
            ],
            [
                'username' => 'admin_poli',
                'unit_id' => $poliId,
                'role_name' => User::ROLE_ADMIN_UNIT,
                'password_hash' => 'Password123!',
                'full_name' => 'Admin Poli Rawat Jalan',
                'is_active' => true,
            ],
            [
                'username' => 'admin_ranap',
                'unit_id' => $ranapId,
                'role_name' => User::ROLE_ADMIN_UNIT,
                'password_hash' => 'Password123!',
                'full_name' => 'Admin Rawat Inap',
                'is_active' => true,
            ],
            [
                'username' => 'admin_igd',
                'unit_id' => $igdId,
                'role_name' => User::ROLE_ADMIN_UNIT,
                'password_hash' => 'Password123!',
                'full_name' => 'Admin IGD',
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['username' => $user['username']],
                $user
            );
        }
    }
}