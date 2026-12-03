<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Club;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class UserTest extends TestCase
{
    use DatabaseTransactions;

    private function setupClubAndAdmin(): array
    {
        $club = Club::factory()->create();
        setPermissionsTeamId($club);

        $user = User::factory()->create();
        $user->assignRole('club admin');

        return [$club, $user];
    }

    private function createUserRequestData(Club $club, array $overrides = []): array
    {
        $defaultData = [
            'data' => [
                'type' => 'users',
                'attributes' => [
                    'name' => 'John Doe',
                    'email' => 'john.doe@example.com',
                    'password' => 'securePassword123',
                    'preferredLocale' => 'de'
                ],
                'relationships' => [
                    'club' => [
                        'data' => [
                            'type' => 'clubs',
                            'id' => (string) $club->getKey()
                        ]
                    ],
                    'roles' => [
                        'data' => [
                            [
                                'type' => 'roles',
                                'id' => '3'
                            ]
                        ]
                    ]
                ]
            ]
        ];

        return array_merge_recursive($defaultData, $overrides);
    }

    public function test_club_can_only_get_own_users(): void
    {
        $otherClub = Club::factory()->create();
        $otherUser = User::factory()->create();

        setPermissionsTeamId($otherClub);
        $otherUser->assignRole('club admin');

        $club = Club::factory()->create();
        setPermissionsTeamId($club);

        // for some reason the application crashes, when assigning roles within
        // a collections each() callback.
        for ($i = 0; $i < 2; $i++) {
            User::factory()->create([
                'name' => 'user1'
            ])->assignRole('club admin');
        }
        $users = User::where('name', 'user1')->get();

        $response = $this
            ->actingAs($club)
            ->jsonApi()
            ->expects('users')
            ->get('/api/v1/users');

        $response
            ->assertOk()
            ->assertFetchedMany($users)
            ->assertJsonMissing([
                'data' => [
                    [
                        'type' => 'users',
                        'id' => $otherUser->getKey(),
                    ],
                ],
            ]);
    }

    public function test_admin_can_create_new_user_with_roles(): void
    {
        [$club, $user] = $this->setupClubAndAdmin();
        $requestData = $this->createUserRequestData($club);

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->withData($requestData['data'])
            ->post('/api/v1/users');

        $response
            ->assertCreated()
            ->assertJson([
                'data' => [
                    'type' => 'users',
                    'attributes' => [
                        'name' => 'John Doe',
                        'email' => 'john.doe@example.com',
                        'preferredLocale' => 'de'
                    ]
                ]
            ]);

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->includePaths('roles')
            ->get('/api/v1/users/' . $response->json('data.id'));

        $response
            ->assertOk()
            ->assertJson([
                'data' => [
                    'type' => 'users',
                    'id' => $response->json('data.id'),
                    'relationships' => [
                        'roles' => [
                            'data' => [
                                [
                                    'type' => 'roles',
                                    'id' => '3'
                                ]
                            ]
                        ]
                    ]
                ]
            ]);
    }

    public function test_admin_can_update_user_with_roles(): void
    {
        [$club, $user] = $this->setupClubAndAdmin();
        $requestData = $this->createUserRequestData($club);

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->withData($requestData['data'])
            ->post('/api/v1/users');


        $userId = $response->json('data.id');

        $updateRequestData = [
            'data' => [
                'type' => 'users',
                'id' => $userId,
                'attributes' => [
                    'name' => 'Jahne Doe',
                    'email' => 'john.doe@example.com',
                    'preferredLocale' => 'en'
                ],
                'relationships' => [
                    'roles' => [
                        'data' => [
                            [
                                'type' => 'roles',
                                'id' => '2'
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $updateResponse = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->withData($updateRequestData['data'])
            ->patch("/api/v1/users/{$userId}");

        $updateResponse
            ->assertOk()
            ->assertJson([
                'data' => [
                    'type' => 'users',
                    'id' => $userId,
                    'attributes' => [
                        'name' => 'Jahne Doe',
                        'preferredLocale' => 'en'
                    ]
                ]
            ]);

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->includePaths('roles')
            ->get("/api/v1/users/{$userId}");
        $response
            ->assertOk()
            ->assertJson([
                'data' => [
                    'type' => 'users',
                    'id' => $userId,
                    'relationships' => [
                        'roles' => [
                            'data' => [
                                [
                                    'type' => 'roles',
                                    'id' => '2'
                                ]
                            ]
                        ]
                    ]
                ]
            ]);
    }

    private function superAdminRoleId(): string
    {
        return (string) Role::findByName('super admin')->getKey();
    }

    private function createSuperAdmin(Club $club): User
    {
        setPermissionsTeamId($club);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super admin');

        return $superAdmin;
    }

    public function test_club_admin_cannot_create_user_with_super_admin_role(): void
    {
        [$club, $user] = $this->setupClubAndAdmin();
        $requestData = $this->createUserRequestData($club);
        $requestData['data']['relationships']['roles']['data'] = [
            ['type' => 'roles', 'id' => $this->superAdminRoleId()],
        ];

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->withData($requestData['data'])
            ->post('/api/v1/users');

        $response->assertStatus(422);
        $this->assertDatabaseMissing('users', ['email' => 'john.doe@example.com']);
    }

    public function test_club_admin_cannot_give_existing_user_super_admin_role(): void
    {
        [$club, $user] = $this->setupClubAndAdmin();
        $member = User::factory()->create();
        $member->assignRole('club treasurer');

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->withData([
                'type' => 'users',
                'id' => (string) $member->getKey(),
                'attributes' => [
                    'name' => $member->name,
                    'email' => $member->email,
                    'preferredLocale' => 'de',
                ],
                'relationships' => [
                    'roles' => ['data' => [['type' => 'roles', 'id' => $this->superAdminRoleId()]]],
                ],
            ])
            ->patch('/api/v1/users/' . $member->getKey());

        $response->assertStatus(422);
        $this->assertFalse($member->fresh()->isSuperAdmin());
    }

    public function test_club_admin_cannot_update_or_delete_super_admin(): void
    {
        [$club, $user] = $this->setupClubAndAdmin();
        $superAdmin = $this->createSuperAdmin($club);
        setPermissionsTeamId($club);

        $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('users')
            ->withData([
                'type' => 'users',
                'id' => (string) $superAdmin->getKey(),
                'attributes' => [
                    'name' => $superAdmin->name,
                    'email' => 'attacker@example.com',
                    'preferredLocale' => 'de',
                ],
                'relationships' => [
                    'roles' => ['data' => [['type' => 'roles', 'id' => $this->superAdminRoleId()]]],
                ],
            ])
            ->patch('/api/v1/users/' . $superAdmin->getKey())
            ->assertForbidden();

        $this
            ->actingAs($user)
            ->jsonApi()
            ->delete('/api/v1/users/' . $superAdmin->getKey())
            ->assertForbidden();

        $this->assertNotEquals('attacker@example.com', $superAdmin->fresh()->email);
        $this->assertNotNull($superAdmin->fresh());
    }

    public function test_club_admin_does_not_see_super_admin_role(): void
    {
        [, $user] = $this->setupClubAndAdmin();

        $response = $this
            ->actingAs($user)
            ->jsonApi()
            ->expects('roles')
            ->get('/api/v1/roles');

        $response->assertOk();
        $this->assertNotContains('super admin', collect($response->json('data'))->pluck('attributes.name')->all());
        $this->assertContains('club admin', collect($response->json('data'))->pluck('attributes.name')->all());
    }
}
