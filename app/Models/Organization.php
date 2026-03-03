<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Cashier\Billable;

class Organization extends Model
{
    use Billable, HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    /**
     * Members of this organization.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Owner of this organization.
     */
    public function owner(): ?User
    {
        return $this->users()->wherePivot('role', 'owner')->first();
    }

    /**
     * Projects belonging to this organization.
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * Get the organization's current subscription plan name.
     */
    public function planName(): string
    {
        if (!$this->subscribed('default')) {
            return 'free';
        }

        $subscription = $this->subscription('default');

        return match (true) {
            $subscription->hasPrice(config('saas.plans.enterprise.monthly'))
                || $subscription->hasPrice(config('saas.plans.enterprise.yearly')) => 'enterprise',
            $subscription->hasPrice(config('saas.plans.pro.monthly'))
                || $subscription->hasPrice(config('saas.plans.pro.yearly')) => 'pro',
            $subscription->hasPrice(config('saas.plans.basic.monthly'))
                || $subscription->hasPrice(config('saas.plans.basic.yearly')) => 'basic',
            default => 'free',
        };
    }

    /**
     * Check if the organization has an active subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscribed('default');
    }
}
