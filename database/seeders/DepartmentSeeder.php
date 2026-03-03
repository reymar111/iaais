<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        Department::firstOrCreate(
            ['code' => 'CAS'],
            ['name' => 'College of Arts and Sciences']
        );
    }
}
