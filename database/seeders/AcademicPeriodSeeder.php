<?php

namespace Database\Seeders;

use App\Enums\Semester;
use App\Models\AcademicPeriod;
use Illuminate\Database\Seeder;

class AcademicPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $periods = [
            ['school_year' => '2024-2025', 'semester' => Semester::First,  'is_active' => false],
            ['school_year' => '2024-2025', 'semester' => Semester::Second, 'is_active' => false],
            ['school_year' => '2025-2026', 'semester' => Semester::First,  'is_active' => true],
        ];

        foreach ($periods as $data) {
            AcademicPeriod::firstOrCreate(
                ['school_year' => $data['school_year'], 'semester' => $data['semester']],
                ['is_active' => $data['is_active']]
            );
        }
    }
}
