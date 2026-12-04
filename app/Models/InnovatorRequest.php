<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class InnovatorRequest extends Model
{
    protected $guarded = [];

    // در مدل InnovatorRequest
    protected static function booted(): void
    {
        static::created(function () {
            Cache::forget('menu_badge_counts');
        });
        static::updated(function () {
            Cache::forget('menu_badge_counts');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function activityCategory()
    {
        return $this->belongsTo(ActivityCategory::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
