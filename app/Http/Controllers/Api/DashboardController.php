<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Customer (workspace owner) dashboard data.
     */
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $user = $request->user();

        // Verify membership
        if (!$user->organizations()->where('organizations.id', $organization->id)->exists()) {
            abort(403);
        }

        return response()->json([
            'organization' => $organization,
            'stats' => [
                'total_projects' => $organization->projects()->count(),
                'active_projects' => $organization->projects()->where('status', 'active')->count(),
                'team_members' => $organization->users()->count(),
            ],
            'recent_projects' => $organization->projects()
                ->orderBy('updated_at', 'desc')
                ->limit(5)
                ->get(),
            'subscription' => [
                'plan' => $organization->planName(),
                'active' => $organization->hasActiveSubscription(),
            ],
        ]);
    }
}
