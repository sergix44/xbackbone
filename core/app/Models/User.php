<?php

namespace XBB\Models;

use Illuminate\Auth\MustVerifyEmail as ImplementMustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use XBB\Models\Properties\ResourceType;
use XBB\Models\Properties\UserStatus;

/**
 * @property UserStatus $status
 * @property int $quota Storage quota in bytes; -1 means unlimited.
 * @property-read string $avatar
 */
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    use HasApiTokens, HasFactory, ImplementMustVerifyEmail, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $appends = [
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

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
            'status' => UserStatus::class,
            'is_admin' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<\XBB\Models\Resource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class);
    }

    /**
     * Stored in lowercase, like Fortify searches it: some databases compare text by case.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::set(static fn (string $value): string => Str::lower($value));
    }

    public function isDisabled(): bool
    {
        return $this->status === UserStatus::DISABLED;
    }

    public function getAvatarAttribute(): string
    {
        return 'https://www.gravatar.com/avatar/'.hash('sha256', strtolower($this->email)).'?d=robohash&r=x';
    }

    /**
     * Total bytes the user's uploaded media occupy (directories are containers, not media).
     */
    public function storageUsed(): int
    {
        return (int) $this->resources()
            ->where('type', '!=', ResourceType::DIRECTORY->value)
            ->sum('size');
    }

    /**
     * A negative (or unset) quota means the user may store an unlimited amount.
     */
    public function hasUnlimitedQuota(): bool
    {
        return ($this->quota ?? -1) < 0;
    }
}
