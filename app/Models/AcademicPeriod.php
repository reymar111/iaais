<?php

namespace App\Models;

use App\Enums\Semester;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicPeriod extends Model
{
    protected $fillable = [
        'school_year',
        'semester',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'semester'  => Semester::class,
            'is_active' => 'boolean',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Human-readable label, e.g. "2025-2026 — 1st Semester".
     */
    public function getFullLabelAttribute(): string
    {
        return "{$this->school_year} — {$this->semester->label()}";
    }
}
