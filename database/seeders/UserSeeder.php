<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $bsit   = Department::where('code', 'BSIT')->first();
        $bsba   = Department::where('code', 'BSBA')->first();
        $bsed   = Department::where('code', 'BSED')->first();
        $bscrim = Department::where('code', 'BSCRIM')->first();

        // ── Admin ──────────────────────────────────────────────────────────────
        $admin = User::firstOrCreate(
            ['email' => 'admin@slcb.edu.ph'],
            [
                'name'          => 'ACTIS Admin',
                'password'      => Hash::make('password'),
                'role'          => UserRole::Admin,
                'department_id' => null,
                'is_active'     => true,
            ]
        );
        $admin->syncRoles(UserRole::Admin->value);

        // ── Dean ───────────────────────────────────────────────────────────────
        $dean = User::firstOrCreate(
            ['email' => 'dean@slcb.edu.ph'],
            [
                'name'          => 'Dean of Academic Affairs',
                'password'      => Hash::make('password'),
                'role'          => UserRole::Dean,
                'department_id' => null,
                'is_active'     => true,
            ]
        );
        $dean->syncRoles(UserRole::Dean->value);

        // ── Program Chairs ─────────────────────────────────────────────────────
        $chairs = [
            [
                'name'          => 'Maria Santos',
                'email'         => 'chair.bsit@slcb.edu.ph',
                'department_id' => $bsit?->id,
            ],
            [
                'name'          => 'Jose Reyes',
                'email'         => 'chair.bsba@slcb.edu.ph',
                'department_id' => $bsba?->id,
            ],
            [
                'name'          => 'Lourdes Bautista',
                'email'         => 'chair.bsed@slcb.edu.ph',
                'department_id' => $bsed?->id,
            ],
            [
                'name'          => 'Rodrigo Castillo',
                'email'         => 'chair.bscrim@slcb.edu.ph',
                'department_id' => $bscrim?->id,
            ],
        ];

        foreach ($chairs as $data) {
            $chair = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'          => $data['name'],
                    'password'      => Hash::make('password'),
                    'role'          => UserRole::ProgramChair,
                    'department_id' => $data['department_id'],
                    'is_active'     => true,
                ]
            );
            $chair->syncRoles(UserRole::ProgramChair->value);
        }

        // ── Faculty ────────────────────────────────────────────────────────────
        $faculty = [
            // BSIT
            [
                'name'          => 'Ana Dela Cruz',
                'email'         => 'faculty1.bsit@slcb.edu.ph',
                'department_id' => $bsit?->id,
            ],
            [
                'name'          => 'Pedro Aquino',
                'email'         => 'faculty2.bsit@slcb.edu.ph',
                'department_id' => $bsit?->id,
            ],
            // BSBA
            [
                'name'          => 'Luisa Fernandez',
                'email'         => 'faculty1.bsba@slcb.edu.ph',
                'department_id' => $bsba?->id,
            ],
            [
                'name'          => 'Ramon Garcia',
                'email'         => 'faculty2.bsba@slcb.edu.ph',
                'department_id' => $bsba?->id,
            ],
            // BSED
            [
                'name'          => 'Rosa Mendoza',
                'email'         => 'faculty1.bsed@slcb.edu.ph',
                'department_id' => $bsed?->id,
            ],
            [
                'name'          => 'Elena Torres',
                'email'         => 'faculty2.bsed@slcb.edu.ph',
                'department_id' => $bsed?->id,
            ],
            // BSCRIM
            [
                'name'          => 'Carlos Villanueva',
                'email'         => 'faculty1.bscrim@slcb.edu.ph',
                'department_id' => $bscrim?->id,
            ],
            [
                'name'          => 'Dante Pascual',
                'email'         => 'faculty2.bscrim@slcb.edu.ph',
                'department_id' => $bscrim?->id,
            ],
        ];

        foreach ($faculty as $data) {
            $member = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'          => $data['name'],
                    'password'      => Hash::make('password'),
                    'role'          => UserRole::Faculty,
                    'department_id' => $data['department_id'],
                    'is_active'     => true,
                ]
            );
            $member->syncRoles(UserRole::Faculty->value);
        }
    }
}
