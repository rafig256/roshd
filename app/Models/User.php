<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
        protected $fillable = [
        'name',
        'family',
        'national_code',
        'mobile',
        'email',
        'password',
        'birth_date',
        'gender',
        'avatar_path',
        'status',
        'is_innovator',
    ];
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('home_stats'));
        static::deleted(fn () => Cache::forget('home_stats'));
    }

    public function innovatorRequests()
    {
        return $this->hasMany(InnovatorRequest::class);
    }

    public function organizationMembers(): HasMany
    {
        return $this->hasMany(OrganizationMember::class, 'user_id');
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members', 'user_id', 'organization_id')
            ->using(OrganizationMember::class)
            ->withPivot(['position', 'joined_at', 'left_at', 'is_active'])
            ->withTimestamps();
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }
}
