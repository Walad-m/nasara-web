<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password', 'role', 'stakeholder_approved_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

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
            'stakeholder_approved_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function canOverrideSafety(): bool
    {
        return in_array($this->role, ['provider', 'admin'], true);
    }

    public function providerAssignments(): HasMany
    {
        return $this->hasMany(ProviderAssignment::class, 'provider_user_id');
    }

    public function riderAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'rider_user_id');
    }
}
