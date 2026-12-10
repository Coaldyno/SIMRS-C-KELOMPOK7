<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            MasterAndUserSeeder::class,
            MedicineFormularySeeder::class,
            Icd10CatalogSeeder::class,
            PatientDirectorySeeder::class,
        ] as $seederClass) {
            if (class_exists($seederClass)) {
                $this->call($seederClass);
            }
        }

        if (class_exists(Icd10CatalogSeeder::class) && method_exists(Icd10CatalogSeeder::class, 'seedDemoMedicalRecords')) {
            app(Icd10CatalogSeeder::class)->seedDemoMedicalRecords();
        }

        if (class_exists(MedicineFormularySeeder::class) && method_exists(MedicineFormularySeeder::class, 'seedDemoPrescriptions')) {
            app(MedicineFormularySeeder::class)->seedDemoPrescriptions();
        }
    }
}
