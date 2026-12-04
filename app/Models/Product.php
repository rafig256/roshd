<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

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
        'published_at', // این فیلد را اگر در دیتابیس دارید، به Fillable اضافه کنید
    ];

    // تعریف فقط به صورت متد (روش مدرن لاراول)
    protected function casts(): array
    {
        return [
            'physical_specs'   => 'array',
            'software_specs'   => 'array',
            'lab_specs'        => 'array',
            'tech_stack'       => 'array',
            'tags'             => 'array',
            'gallery'          => 'array',
            'documents'        => 'array',
            'stage_changed_at' => 'datetime',
            'published_at'     => 'datetime',
            'launched_at'      => 'date',
            'is_featured'      => 'boolean',
            'trl_level'        => 'integer',
        ];
    }

    protected static function booted()
    {
        static::created(function () {
            Cache::forget('menu_badge_counts');
        });
        static::updated(function () {
            Cache::forget('menu_badge_counts');
        });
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
