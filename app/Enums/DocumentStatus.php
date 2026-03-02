<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case ReturnedByChair = 'returned_by_chair';
    case ApprovedByChair = 'approved_by_chair';
    case Transmitted = 'transmitted';
    case ReturnedByDean = 'returned_by_dean';
    case Accepted = 'accepted';

    public function label(): string
    {
        return match($this) {
            self::Draft           => 'Draft',
            self::Submitted       => 'Submitted',
            self::ReturnedByChair => 'Returned by Chair',
            self::ApprovedByChair => 'Approved by Chair',
            self::Transmitted     => 'Transmitted',
            self::ReturnedByDean  => 'Returned by Dean',
            self::Accepted        => 'Accepted',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Draft           => 'gray',
            self::Submitted       => 'blue',
            self::ReturnedByChair => 'orange',
            self::ApprovedByChair => 'green',
            self::Transmitted     => 'purple',
            self::ReturnedByDean  => 'red',
            self::Accepted        => 'emerald',
        };
    }
}
