<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,  // Spatie roles must exist before users
            DepartmentSeeder::class,          // Departments before users (FK constraint)
            DocumentCategorySeeder::class,
            AcademicPeriodSeeder::class,
            UserSeeder::class,
            DocumentSeeder::class,            // Sample documents with workflow history
        ]);
    }
}
