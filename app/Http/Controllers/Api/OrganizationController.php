<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrganizationController extends Controller
{
    /**
     * List organizations the authenticated user belongs to.
     */
    public function index(Request $request): JsonResponse
    {
        $organizations = $request->user()
            ->organizations()
            ->withCount('users')
            ->get();

        return response()->json(['organizations' => $organizations]);
    }

    /**
     * Show a specific organization.
     */
    public function show(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOrganizationAccess($request->user(), $organization);

        return response()->json([
            'organization' => $organization->load('users'),
        ]);
    }

    /**
     * Create a new organization.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $organization = Organization::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::random(5),
        ]);

        $organization->users()->attach($request->user()->id, ['role' => 'owner']);

        return response()->json([
            'organization' => $organization,
        ], 201);
    }

    /**
     * Update an organization.
     */
    public function update(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOrganizationAccess($request->user(), $organization, ['owner', 'admin']);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'settings' => ['sometimes', 'array'],
        ]);

        $organization->update($validated);

        return response()->json([
            'organization' => $organization->fresh(),
        ]);
    }

    /**
     * Delete an organization (owner only).
     */
    public function destroy(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOrganizationAccess($request->user(), $organization, ['owner']);

        $organization->delete();

        return response()->json(['message' => 'Organization deleted.']);
    }

    /**
     * Invite a user to the organization.
     */
    public function inviteMember(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOrganizationAccess($request->user(), $organization, ['owner', 'admin']);

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'role' => ['required', 'in:admin,member'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        if ($organization->users()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'User is already a member.'], 422);
        }

        $organization->users()->attach($user->id, ['role' => $validated['role']]);

        return response()->json([
            'message' => 'Member added successfully.',
            'member' => $user,
        ]);
    }

    /**
     * Remove a member from the organization.
     */
    public function removeMember(Request $request, Organization $organization, User $user): JsonResponse
    {
        $this->authorizeOrganizationAccess($request->user(), $organization, ['owner', 'admin']);

        if ($request->user()->id === $user->id) {
            return response()->json(['message' => 'Cannot remove yourself.'], 422);
        }

        $organization->users()->detach($user->id);

        return response()->json(['message' => 'Member removed.']);
    }

    /**
     * List members of an organization.
     */
    public function members(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeOrganizationAccess($request->user(), $organization);

        $members = $organization->users()->get()->map(fn ($user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->pivot->role,
            'joined_at' => $user->pivot->created_at,
        ]);

        return response()->json(['members' => $members]);
    }

    /**
     * Verify the user has access to the organization with the required role.
     */
    private function authorizeOrganizationAccess(User $user, Organization $organization, array $roles = []): void
    {
        $membership = $user->organizations()->where('organizations.id', $organization->id)->first();

        if (!$membership) {
            abort(403, 'You do not have access to this organization.');
        }

        if (!empty($roles) && !in_array($membership->pivot->role, $roles)) {
            abort(403, 'Insufficient permissions.');
        }
    }
}
