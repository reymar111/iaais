<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Program;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        $cas = Department::where('code', 'CAS')->first();

        $programs = [
            ['name' => 'Bachelor of Science in Information Technology', 'code' => 'BSIT'],
            ['name' => 'Bachelor of Science in Business Administration', 'code' => 'BSBA'],
            ['name' => 'Bachelor of Science in Education',               'code' => 'BSED'],
            ['name' => 'Bachelor of Science in Criminology',             'code' => 'BSCRIM'],
        ];

        foreach ($programs as $data) {
            Program::firstOrCreate(
                ['code' => $data['code']],
                ['name' => $data['name'], 'department_id' => $cas->id]
            );
        }
    }
}
