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

            // Data contoh awal yang sudah dipakai seeder feedback/notifikasi/audit.
            ClaimFileSeeder::class,
            ClaimFileChecklistSeeder::class,

            // Tambahan 5 variasi status untuk setiap unit pelayanan aktif.
            PatientVisitDemoSeeder::class,

            ClaimFeedbackSeeder::class,
            NotificationSeeder::class,
            AuditLogSeeder::class,
            ClaimScanFileSeeder::class,
            PatientVisitDemoSeeder::class,
        ]);
    }
}
