<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        Department::firstOrCreate(
            ['code' => 'CAS', 'name' => 'College of Arts and Sciences'],
            ['code' => 'CED', 'name' => 'College of Education'],
            ['code' => 'CICS', 'name' => 'College of Information in Computing Sciences'],
            ['code' => 'CCJE', 'name' => 'College of Criminal Justice Education'],
            ['code' => 'GS', 'name' => 'Graduate School'],
        );
    }
}
