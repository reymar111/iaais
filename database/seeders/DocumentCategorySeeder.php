<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Grade Report',             'slug' => 'grade_report'],
            ['name' => 'CHED Compliance Report',   'slug' => 'ched_compliance'],
            ['name' => 'Syllabus',                 'slug' => 'syllabus'],
            ['name' => 'Faculty Load',             'slug' => 'faculty_load'],
            ['name' => 'Memorandum',               'slug' => 'memorandum'],
            ['name' => 'Advisory',                 'slug' => 'advisory'],
            ['name' => 'Accomplishment Report',    'slug' => 'accomplishment_report'],
            ['name' => 'Others',                   'slug' => 'others'],
        ];

        foreach ($categories as $data) {
            DocumentCategory::firstOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
