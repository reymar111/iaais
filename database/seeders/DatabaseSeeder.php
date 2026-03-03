<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,  // Spatie roles must exist before users
            DepartmentSeeder::class,          // CAS department
            ProgramSeeder::class,             // Programs under CAS (BSIT, BSBA, BSED, BSCRIM)
            DocumentCategorySeeder::class,
            AcademicPeriodSeeder::class,
            UserSeeder::class,
            DocumentSeeder::class,            // Sample documents with workflow history
        ]);
    }
}
