<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationMember
{
    /**
     * Ensure the user is a member of the requested organization.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->route('organization');

        if (!$organization) {
            return $next($request);
        }

        $isMember = $request->user()
            ->organizations()
            ->where('organizations.id', $organization->id)
            ->exists();

        if (!$isMember) {
            return response()->json(['message' => 'You are not a member of this organization.'], 403);
        }

        return $next($request);
    }
}
