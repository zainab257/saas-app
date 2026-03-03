<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Organizations this user belongs to.
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get the current active organization for the user.
     */
    public function currentOrganization(): ?Organization
    {
        return $this->organizations()->first();
    }

    /**
     * Check if user is a super admin (SaaS owner).
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_admin === true;
    }

    /**
     * Check if user owns an organization.
     */
    public function ownsOrganization(Organization $organization): bool
    {
        return $this->organizations()
            ->wherePivot('role', 'owner')
            ->where('organizations.id', $organization->id)
            ->exists();
    }

    /**
     * Get user's role within an organization.
     */
    public function roleInOrganization(Organization $organization): ?string
    {
        $pivot = $this->organizations()
            ->where('organizations.id', $organization->id)
            ->first();

        return $pivot?->pivot?->role;
    }
}
