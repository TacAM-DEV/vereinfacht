<?php

namespace App\Actions\User;

use App\Models\Scopes\ClubScope;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginActionResult
{
    public function __construct(public string $token, public User $user, public int $clubId)
    {
    }
}

class Login
{
    public function execute(Request $request): LoginActionResult
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::withoutGlobalScope(ClubScope::class)->where('email', $credentials['email'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        // start in a club the user manages; users with other roles in their
        // first club could not log in before
        $club = $user->managedClubs()->first() ?? $user->getDefaultClub();

        if (!$club) {
            throw new AuthorizationException(__('auth.no_club'));
        }

        setPermissionsTeamId($club);

        if (!$user->hasRole('club admin')) {
            throw new AuthorizationException(__('auth.club_admins_only'));
        }

        return new LoginActionResult(
            $user->createToken('Club Admin Auth Token', ['*'], now()->addWeek())->plainTextToken,
            $user,
            $club->id,
        );
    }
}
