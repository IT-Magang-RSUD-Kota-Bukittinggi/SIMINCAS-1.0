<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UnitSeeder::class,
            UserSeeder::class,
            MasterChecklistSeeder::class,
            ClaimFileSeeder::class,
            ClaimFileChecklistSeeder::class,
            ClaimFeedbackSeeder::class,
            NotificationSeeder::class,
            AuditLogSeeder::class,
            ClaimScanFileSeeder::class,
            PatientVisitDemoSeeder::class,
        ]);
    }
}