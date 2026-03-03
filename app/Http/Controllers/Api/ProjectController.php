<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * List projects for an organization.
     */
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeAccess($request->user(), $organization);

        $projects = $organization->projects()
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json($projects);
    }

    /**
     * Create a new project.
     */
    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorizeAccess($request->user(), $organization, ['owner', 'admin']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'in:active,archived,draft'],
        ]);

        $project = $organization->projects()->create($validated);

        return response()->json(['project' => $project], 201);
    }

    /**
     * Show a specific project.
     */
    public function show(Request $request, Organization $organization, Project $project): JsonResponse
    {
        $this->authorizeAccess($request->user(), $organization);
        $this->ensureProjectBelongsToOrg($project, $organization);

        return response()->json(['project' => $project]);
    }

    /**
     * Update a project.
     */
    public function update(Request $request, Organization $organization, Project $project): JsonResponse
    {
        $this->authorizeAccess($request->user(), $organization, ['owner', 'admin']);
        $this->ensureProjectBelongsToOrg($project, $organization);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:active,archived,draft'],
        ]);

        $project->update($validated);

        return response()->json(['project' => $project->fresh()]);
    }

    /**
     * Delete a project.
     */
    public function destroy(Request $request, Organization $organization, Project $project): JsonResponse
    {
        $this->authorizeAccess($request->user(), $organization, ['owner', 'admin']);
        $this->ensureProjectBelongsToOrg($project, $organization);

        $project->delete();

        return response()->json(['message' => 'Project deleted.']);
    }

    private function authorizeAccess($user, Organization $organization, array $roles = []): void
    {
        $membership = $user->organizations()->where('organizations.id', $organization->id)->first();

        if (!$membership) {
            abort(403, 'You do not have access to this organization.');
        }

        if (!empty($roles) && !in_array($membership->pivot->role, $roles)) {
            abort(403, 'Insufficient permissions.');
        }
    }

    private function ensureProjectBelongsToOrg(Project $project, Organization $organization): void
    {
        if ($project->organization_id !== $organization->id) {
            abort(404);
        }
    }
}
