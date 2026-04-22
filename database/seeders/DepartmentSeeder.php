<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Program;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        // Create departments
        $departments = [
            'cics' => Department::firstOrCreate(['code' => 'CICS', 'name' => 'College of Information and Computing Sciences']),
            'cas'  => Department::firstOrCreate(['code' => 'CAS', 'name' => 'College of Arts and Sciences']),
            'coed' => Department::firstOrCreate(['code' => 'CED', 'name' => 'College of Education']),
            'ccje' => Department::firstOrCreate(['code' => 'CCJE', 'name' => 'College of Criminal Justice Education']),
            // 'gs'   => Department::firstOrCreate(['code' => 'GS', 'name' => 'Graduate School']),
        ];


        // Batch create remaining programs
        foreach ([
            ['code' => 'AB-ENG', 'name' => 'Bachelor of Arts in English', 'dept' => 'cas'],
            ['code' => 'AB-POLSCI', 'name' => 'Bachelor of Arts in Political Science', 'dept' => 'cas'],
            ['code' => 'BSED', 'name' => 'Bachelor of Secondary Education', 'dept' => 'coed'],
            ['code' => 'BEED', 'name' => 'Bachelor of Elementary Education', 'dept' => 'coed'],
            // ['code' => 'UE', 'name' => 'Unit Earners', 'dept' => 'coed'],
            ['code' => 'BSIT', 'name' => 'Bachelor of Science in Information Technology', 'dept' => 'cics'],
            ['code' => 'BSCRIM', 'name' => 'Bachelor of Science in Criminology', 'dept' => 'ccje'],
            // ['code' => 'MAED', 'name' => 'Master of Arts in Education', 'dept' => 'gs'],
            // ['code' => 'MPA', 'name' => 'Master in Public Administration', 'dept' => 'gs'],
        ] as $prog) {
            Program::firstOrCreate(
                ['name' => $prog['name']],
                ['code' => $prog['code'], 'department_id' => $departments[$prog['dept']]->id]
            );
        }
    }
}
