<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Cashier\Subscription;

class AdminDashboardController extends Controller
{
    /**
     * SaaS owner dashboard statistics.
     */
    public function stats(): JsonResponse
    {
        return response()->json([
            'total_users' => User::count(),
            'total_organizations' => Organization::count(),
            'total_projects' => Project::count(),
            'active_subscriptions' => Subscription::query()->active()->count(),
            'new_users_this_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
            'new_orgs_this_month' => Organization::where('created_at', '>=', now()->startOfMonth())->count(),
            'new_projects_this_month' => Project::where('created_at', '>=', now()->startOfMonth())->count(),
        ]);
    }

    /**
     * List all users (paginated).
     */
    public function users(Request $request): JsonResponse
    {
        $users = User::query()
            ->withCount('organizations')
            ->when($request->query('search'), function ($q, $search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($users);
    }

    /**
     * Show a single user with their organizations.
     */
    public function showUser(User $user): JsonResponse
    {
        return response()->json([
            'user' => $user->load('organizations'),
        ]);
    }

    /**
     * Toggle admin status for a user.
     */
    public function toggleAdmin(User $user): JsonResponse
    {
        $user->update(['is_admin' => !$user->is_admin]);

        return response()->json([
            'message' => $user->is_admin ? 'User promoted to admin.' : 'Admin privileges removed.',
            'user' => $user,
        ]);
    }

    /**
     * Create a new user from admin panel.
     */
    public function storeUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_admin' => $validated['is_admin'] ?? false,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($user->is_admin ? 'super-admin' : 'org-member');

        return response()->json(['user' => $user, 'message' => 'User created.'], 201);
    }

    /**
     * Update a user from admin panel.
     */
    public function updateUser(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['sometimes', 'string', 'min:8'],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json(['user' => $user->fresh(), 'message' => 'User updated.']);
    }

    /**
     * Delete a user.
     */
    public function deleteUser(User $user): JsonResponse
    {
        if ($user->isSuperAdmin()) {
            return response()->json(['message' => 'Cannot delete a super admin.'], 422);
        }

        $user->organizations()->detach();
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }

    /**
     * List all organizations (paginated).
     */
    public function organizations(Request $request): JsonResponse
    {
        $organizations = Organization::query()
            ->withCount(['users', 'projects'])
            ->when($request->query('search'), function ($q, $search) {
                $q->where('name', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($organizations);
    }

    /**
     * Show a single organization with members and projects.
     */
    public function showOrganization(Organization $organization): JsonResponse
    {
        return response()->json([
            'organization' => $organization->load('users', 'projects'),
        ]);
    }

    /**
     * Create a new organization from admin panel.
     */
    public function storeOrganization(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_id' => ['sometimes', 'exists:users,id'],
        ]);

        $organization = Organization::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::random(5),
        ]);

        if (!empty($validated['owner_id'])) {
            $organization->users()->attach($validated['owner_id'], ['role' => 'owner']);
        }

        return response()->json([
            'organization' => $organization->loadCount(['users', 'projects']),
            'message' => 'Organization created.',
        ], 201);
    }

    /**
     * Delete an organization (admin force-delete).
     */
    public function deleteOrganization(Organization $organization): JsonResponse
    {
        $organization->projects()->delete();
        $organization->users()->detach();
        $organization->delete();

        return response()->json(['message' => 'Organization deleted.']);
    }

    /**
     * Create a new project from admin panel.
     */
    public function storeProject(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:active,draft,archived'],
            'organization_id' => ['required', 'exists:organizations,id'],
        ]);

        $project = Project::create($validated);

        return response()->json([
            'project' => $project->load('organization:id,name'),
            'message' => 'Project created.',
        ], 201);
    }

    /**
     * List all projects across all organizations.
     */
    public function projects(Request $request): JsonResponse
    {
        $projects = Project::query()
            ->with('organization:id,name')
            ->when($request->query('search'), function ($q, $search) {
                $q->where('name', 'like', "%{$search}%");
            })
            ->when($request->query('status'), function ($q, $status) {
                $q->where('status', $status);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($projects);
    }

    /**
     * Revenue overview data.
     */
    public function revenue(): JsonResponse
    {
        $subscriptions = Subscription::query()->active()->get();

        return response()->json([
            'active_subscriptions' => $subscriptions->count(),
            'subscription_breakdown' => [
                'basic' => $subscriptions->filter(fn ($s) =>
                    $s->hasPrice(config('saas.plans.basic.monthly'))
                    || $s->hasPrice(config('saas.plans.basic.yearly'))
                )->count(),
                'pro' => $subscriptions->filter(fn ($s) =>
                    $s->hasPrice(config('saas.plans.pro.monthly'))
                    || $s->hasPrice(config('saas.plans.pro.yearly'))
                )->count(),
                'enterprise' => $subscriptions->filter(fn ($s) =>
                    $s->hasPrice(config('saas.plans.enterprise.monthly'))
                    || $s->hasPrice(config('saas.plans.enterprise.yearly'))
                )->count(),
            ],
        ]);
    }

    /**
     * List all subscriptions.
     */
    public function subscriptions(Request $request): JsonResponse
    {
        $query = DB::table('subscriptions')
            ->join('organizations', 'subscriptions.organization_id', '=', 'organizations.id')
            ->select(
                'subscriptions.*',
                'organizations.name as organization_name',
                'organizations.slug as organization_slug'
            )
            ->orderBy('subscriptions.created_at', 'desc');

        if ($request->query('status') === 'active') {
            $query->whereNull('subscriptions.ends_at')
                  ->orWhere('subscriptions.ends_at', '>', now());
        } elseif ($request->query('status') === 'cancelled') {
            $query->whereNotNull('subscriptions.ends_at')
                  ->where('subscriptions.ends_at', '<=', now());
        }

        return response()->json($query->paginate(20));
    }

    /**
     * Recent activity log (aggregated from recent DB changes).
     */
    public function activity(): JsonResponse
    {
        $recentUsers = User::orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'name', 'email', 'created_at'])
            ->map(fn ($u) => [
                'type' => 'user_registered',
                'description' => "{$u->name} ({$u->email}) registered",
                'timestamp' => $u->created_at,
            ]);

        $recentOrgs = Organization::orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'name', 'created_at'])
            ->map(fn ($o) => [
                'type' => 'organization_created',
                'description' => "Organization \"{$o->name}\" was created",
                'timestamp' => $o->created_at,
            ]);

        $recentProjects = Project::with('organization:id,name')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'name', 'organization_id', 'created_at'])
            ->map(fn ($p) => [
                'type' => 'project_created',
                'description' => "Project \"{$p->name}\" created in {$p->organization->name}",
                'timestamp' => $p->created_at,
            ]);

        $activity = $recentUsers->concat($recentOrgs)->concat($recentProjects)
            ->sortByDesc('timestamp')
            ->values()
            ->take(25);

        return response()->json(['activity' => $activity]);
    }

    /**
     * Platform settings (read).
     */
    public function settings(): JsonResponse
    {
        return response()->json([
            'app_name' => config('app.name'),
            'app_url' => config('app.url'),
            'app_env' => config('app.env'),
            'debug_mode' => config('app.debug'),
            'mail_driver' => config('mail.default'),
            'queue_driver' => config('queue.default'),
            'cache_driver' => config('cache.default'),
            'stripe_configured' => !empty(config('cashier.key')) && config('cashier.key') !== 'pk_test_your_stripe_publishable_key',
            'plans' => config('saas.plans'),
            'limits' => config('saas.limits'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ]);
    }
}
