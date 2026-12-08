<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Club;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\Auth\Authenticatable;

class ClubPermission
{
    /**
     * Users that manage more than one club choose the club per request with
     * this header (the club management frontend sends the club selected in
     * its session). Without the header, the user's default club is used.
     */
    public const CLUB_HEADER = 'X-Club-Id';

    public function handle(Request $request, Closure $next)
    {
        $authenticable = Auth::guard('sanctum')->user();

        if (!empty($authenticable)) {
            $clubId = $this->getCurrentPermissionsClubId($authenticable, $request);

            // Super admins are global and may use the API without belonging to a club
            // (e.g. the e2e suite's API token). ClubScope does not restrict them.
            if (!$clubId && !$this->isSuperAdmin($authenticable)) {
                return abort(403);
            }

            setPermissionsTeamId($clubId);
        }

        return $next($request);
    }

    protected function isSuperAdmin(Authenticatable $authenticatable): bool
    {
        return $authenticatable instanceof User && $authenticatable->isSuperAdmin();
    }

    protected function getCurrentPermissionsClubId(Authenticatable $authenticatable, Request $request): ?int
    {
        // a club token always belongs to its own club, the header is ignored
        if ($authenticatable instanceof Club) {
            return $authenticatable->id;
        }

        if (!$authenticatable instanceof User) {
            return null;
        }

        $requestedClubId = $request->header(self::CLUB_HEADER);

        if ($requestedClubId === null || $requestedClubId === '') {
            return $authenticatable->getDefaultClub()?->id;
        }

        // The ClubScope filters every resource by the club set here, so a
        // requested club is only accepted when the user manages it.
        if (!ctype_digit((string) $requestedClubId)) {
            return null;
        }

        return $authenticatable->managedClubs()->contains('id', (int) $requestedClubId)
            ? (int) $requestedClubId
            : null;
    }
}
