<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'Bachelor of Science in Information Technology', 'code' => 'BSIT'],
            ['name' => 'Bachelor of Science in Business Administration', 'code' => 'BSBA'],
            ['name' => 'Bachelor of Science in Education',               'code' => 'BSED'],
            ['name' => 'Bachelor of Science in Criminology',             'code' => 'BSCRIM'],
        ];

        foreach ($departments as $data) {
            Department::firstOrCreate(['code' => $data['code']], $data);
        }
    }
}
