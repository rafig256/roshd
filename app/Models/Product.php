<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'created_by',
        'slug',
        'name',
        'name_en',
        'summary',
        'description',
        'logo',
        'website',
        'demo_url',
        'video_url',
        'category',
        'stage',
        'trl_level',
        'stage_changed_at',
        'launched_at',
        'physical_specs',
        'software_specs',
        'lab_specs',
        'tech_stack',
        'tags',
        'status',
        'is_featured',
        'gallery',
        'documents',
        'code',
    ];

    protected $casts = [
        'physical_specs' => 'array',
        'software_specs' => 'array',
        'lab_specs'      => 'array',
        'tech_stack'     => 'array',
        'tags'           => 'array',
        'gallery'        => 'array',
        'documents'      => 'array',
        'launched_at'    => 'date',
        'stage_changed_at' => 'datetime',
        'is_featured'    => 'boolean',
    ];
    protected function casts(): array
    {
        return [
            'physical_specs' => 'array',
            'software_specs' => 'array',
            'lab_specs'      => 'array',
            'tech_stack'     => 'array',
            'tags'           => 'array',
            'gallery'        => 'array',
            'documents'      => 'array',
            'stage_changed_at' => 'datetime',
            'published_at'     => 'datetime',
            'launched_at'      => 'date',
            'is_featured'      => 'boolean',
            'trl_level'        => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
