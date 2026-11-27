<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lists the clubs the authenticated user manages (club admin role), so the
 * club management can offer a club switcher. The chosen club is sent with
 * the X-Club-Id header, see ClubPermission.
 */
class ManagedClubsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user instanceof User) {
            abort(403);
        }

        $currentClubId = getPermissionsTeamId();

        return response()->json([
            'data' => $user->managedClubs()->map(fn ($club) => [
                'id' => (string) $club->id,
                'title' => $club->title,
                'current' => $club->id === $currentClubId,
            ])->values(),
        ]);
    }
}
