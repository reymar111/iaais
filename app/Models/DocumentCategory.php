<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentCategory extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'section',
        'requires_workflow',
    ];

    protected function casts(): array
    {
        return [
            'requires_workflow' => 'boolean',
        ];
    }

    public function scopeWorkflow($query)
    {
        return $query->where('requires_workflow', true);
    }

    public function scopeInternal($query)
    {
        return $query->where('requires_workflow', false);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'category_id');
    }
}
