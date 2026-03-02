<?php

namespace App\Enums;

enum Semester: string
{
    case First  = '1st';
    case Second = '2nd';
    case Summer = 'summer';

    public function label(): string
    {
        return match($this) {
            self::First  => '1st Semester',
            self::Second => '2nd Semester',
            self::Summer => 'Summer',
        };
    }
}
