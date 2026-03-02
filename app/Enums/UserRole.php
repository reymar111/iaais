<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin        = 'admin';
    case Dean         = 'dean';
    case ProgramChair = 'program_chair';
    case Faculty      = 'faculty';

    public function label(): string
    {
        return match($this) {
            self::Admin        => 'ACUTIS / Admin',
            self::Dean         => 'Dean',
            self::ProgramChair => 'Program Chair',
            self::Faculty      => 'Faculty',
        };
    }
}
