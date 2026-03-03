<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    /**
     * Get available subscription plans.
     */
    public function plans(): JsonResponse
    {
        $plans = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'monthly_price' => 9,
                'yearly_price' => 90,
                'monthly_price_id' => config('saas.plans.basic.monthly'),
                'yearly_price_id' => config('saas.plans.basic.yearly'),
                'features' => ['5 projects', '3 team members', 'Basic support'],
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'monthly_price' => 29,
                'yearly_price' => 290,
                'monthly_price_id' => config('saas.plans.pro.monthly'),
                'yearly_price_id' => config('saas.plans.pro.yearly'),
                'features' => ['Unlimited projects', '10 team members', 'Priority support', 'API access'],
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'monthly_price' => 99,
                'yearly_price' => 990,
                'monthly_price_id' => config('saas.plans.enterprise.monthly'),
                'yearly_price_id' => config('saas.plans.enterprise.yearly'),
                'features' => ['Unlimited everything', 'Unlimited team members', 'Dedicated support', 'Custom integrations', 'SLA'],
            ],
        ];

        return response()->json(['plans' => $plans]);
    }

    /**
     * Get current subscription status for an organization.
     */
    public function status(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOwner($request->user(), $organization);

        $subscription = $organization->subscription('default');

        return response()->json([
            'subscribed' => $organization->subscribed('default'),
            'plan' => $organization->planName(),
            'on_trial' => $subscription?->onTrial() ?? false,
            'cancelled' => $subscription?->cancelled() ?? false,
            'ends_at' => $subscription?->ends_at,
            'trial_ends_at' => $subscription?->trial_ends_at,
        ]);
    }

    /**
     * Create a Stripe checkout session for subscribing.
     */
    public function subscribe(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOwner($request->user(), $organization);

        $validated = $request->validate([
            'price_id' => ['required', 'string'],
        ]);

        $checkout = $organization->newSubscription('default', $validated['price_id'])
            ->checkout([
                'success_url' => config('app.frontend_url') . '/billing?success=true',
                'cancel_url' => config('app.frontend_url') . '/billing?cancelled=true',
            ]);

        return response()->json(['checkout_url' => $checkout->url]);
    }

    /**
     * Swap to a different plan.
     */
    public function swap(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOwner($request->user(), $organization);

        $validated = $request->validate([
            'price_id' => ['required', 'string'],
        ]);

        $organization->subscription('default')->swap($validated['price_id']);

        return response()->json([
            'message' => 'Plan changed successfully.',
            'plan' => $organization->planName(),
        ]);
    }

    /**
     * Cancel the current subscription.
     */
    public function cancel(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOwner($request->user(), $organization);

        $organization->subscription('default')->cancel();

        return response()->json(['message' => 'Subscription cancelled.']);
    }

    /**
     * Resume a cancelled subscription.
     */
    public function resume(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOwner($request->user(), $organization);

        $organization->subscription('default')->resume();

        return response()->json(['message' => 'Subscription resumed.']);
    }

    /**
     * Get the Stripe billing portal URL.
     */
    public function billingPortal(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOwner($request->user(), $organization);

        $url = $organization->billingPortalUrl(
            config('app.frontend_url') . '/billing'
        );

        return response()->json(['url' => $url]);
    }

    private function authorizeOwner($user, Organization $organization): void
    {
        if (!$user->ownsOrganization($organization)) {
            abort(403, 'Only the organization owner can manage billing.');
        }
    }
}
