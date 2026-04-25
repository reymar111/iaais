<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {

        // ── Admin ──────────────────────────────────────────────────────────────
        $admin = User::firstOrCreate(
            ['email' => 'admin@slcb.edu.ph'],
            [
                'name'       => 'ACTIS Admin',
                'password'   => Hash::make('password'),
                'role'       => UserRole::Admin,
                'program_id' => null,
                'is_active'  => true,
            ]
        );
        $admin->syncRoles(UserRole::Admin->value);

        // ── Dean ───────────────────────────────────────────────────────────────
        $dean = User::firstOrCreate(
            ['email' => 'dean@slcb.edu.ph'],
            [
                'name'       => 'Dean of Academic Affairs',
                'password'   => Hash::make('password'),
                'role'       => UserRole::Dean,
                'program_id' => null,
                'is_active'  => true,
            ]
        );
        $dean->syncRoles(UserRole::Dean->value);

        // ── Program Chairs ─────────────────────────────────────────────────────
        $chairs = [
            ['name' => 'AB-ENG Chair', 'email' => 'abeng_chair@slcb.edu.ph',   'program_id' => 1],
            ['name' => 'AB-POLSCI Chair', 'email' => 'abpolsci_chair@slcb.edu.ph',   'program_id' => 2],
            ['name' => 'BSED Chair', 'email' => 'bsed_chair@slcb.edu.ph',   'program_id' => 3],
            // ['name' => 'BEED Chair', 'email' => 'beed_chair@slcb.edu.ph',   'program_id' => 4],
            // ['name' => 'UE Chair', 'email' => 'ue_chair@slcb.edu.ph',   'program_id' => 5],
            ['name' => 'BSIT Chair', 'email' => 'bsit_chair@slcb.edu.ph',   'program_id' => 6],
            ['name' => 'BSCRIM Chair', 'email' => 'bscrim_chair@slcb.edu.ph',   'program_id' => 7],
            // ['name' => 'MAED Chair', 'email' => 'maed_chair@slcb.edu.ph',   'program_id' => 8],
            // ['name' => 'MPA Chair', 'email' => 'mpa_chair@slcb.edu.ph',   'program_id' => 9],
        ];

        foreach ($chairs as $data) {
            $chair = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'       => $data['name'],
                    'password'   => Hash::make('password'),
                    'role'       => UserRole::ProgramChair,
                    'program_id' => $data['program_id'],
                    'is_active'  => true,
                ]
            );
            $chair->syncRoles(UserRole::ProgramChair->value);
        }

        // ── Faculty ────────────────────────────────────────────────────────────
        $faculty = [
            ['name' => 'AB-ENG Faculty 1', 'email' => 'abeng_faculty1@slcb.edu.ph',   'program_id' => 1],
            ['name' => 'AB-ENG Faculty 2', 'email' => 'abeng_faculty2@slcb.edu.ph',   'program_id' => 1],
            ['name' => 'AB-POLSCI Faculty 1', 'email' => 'abpolsci_faculty1@slcb.edu.ph',   'program_id' => 2],
            ['name' => 'AB-POLSCI Faculty 2', 'email' => 'abpolsci_faculty2@slcb.edu.ph',   'program_id' => 2],
            ['name' => 'BSED Faculty 1', 'email' => 'bsed_faculty1@slcb.edu.ph',   'program_id' => 3],
            ['name' => 'BSED Faculty 2', 'email' => 'bsed_faculty2@slcb.edu.ph',   'program_id' => 3],
            // ['name' => 'BEED Faculty 1', 'email' => 'beed_faculty1@slcb.edu.ph',   'program_id' => 4],
            // ['name' => 'BEED Faculty 2', 'email' => 'beed_faculty2@slcb.edu.ph',   'program_id' => 4],
            // ['name' => 'UE Faculty 1', 'email' => 'ue_faculty1@slcb.edu.ph',   'program_id' => 5],
            // ['name' => 'UE Faculty 2', 'email' => 'ue_faculty2@slcb.edu.ph',   'program_id' => 5],
            ['name' => 'BSIT Faculty 1', 'email' => 'bsit_faculty1@slcb.edu.ph',   'program_id' => 6],
            ['name' => 'BSIT Faculty 2', 'email' => 'bsit_faculty2@slcb.edu.ph',   'program_id' => 6],
            ['name' => 'BSCRIM Faculty 1', 'email' => 'bscrim_faculty1@slcb.edu.ph',   'program_id' => 7],
            ['name' => 'BSCRIM Faculty 2', 'email' => 'bscrim_faculty2@slcb.edu.ph',   'program_id' => 7],
            // ['name' => 'MAED Faculty 1', 'email' => 'maed_faculty1@slcb.edu.ph',   'program_id' => 8],
            // ['name' => 'MAED Faculty 2', 'email' => 'maed_faculty2@slcb.edu.ph',   'program_id' => 8],
            // ['name' => 'MPA Faculty 1', 'email' => 'mpa_faculty1@slcb.edu.ph',   'program_id' => 9],
            // ['name' => 'MPA Faculty 2', 'email' => 'mpa_faculty2@slcb.edu.ph',   'program_id' => 9],
        ];

        foreach ($faculty as $data) {
            $member = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'       => $data['name'],
                    'password'   => Hash::make('password'),
                    'role'       => UserRole::Faculty,
                    'program_id' => $data['program_id'],
                    'is_active'  => true,
                ]
            );
            $member->syncRoles(UserRole::Faculty->value);
        }
    }
}
