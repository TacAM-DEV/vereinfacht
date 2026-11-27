<?php

namespace Tests\Feature;

use App\Models\Club;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_club_can_list_roles_and_permissions(): void
    {
        $club = Club::factory()->create();

        $roles = $this->actingAs($club)->jsonApi()->expects('roles')->get('/api/v1/roles');
        $roles->assertOk();
        $this->assertContains('club admin', collect($roles->json('data'))->pluck('attributes.name')->all());

        $this->actingAs($club)->jsonApi()->expects('permissions')->get('/api/v1/permissions')->assertOk();
    }

    public function test_roles_and_permissions_cannot_be_changed_via_the_api(): void
    {
        $club = Club::factory()->create();

        $this
            ->actingAs($club)
            ->jsonApi()
            ->withData(['type' => 'roles', 'attributes' => ['name' => 'super club admin']])
            ->post('/api/v1/roles')
            ->assertStatus(405);

        $this
            ->actingAs($club)
            ->jsonApi()
            ->withData(['type' => 'permissions', 'attributes' => ['name' => 'do anything']])
            ->post('/api/v1/permissions')
            ->assertStatus(405);

        $this->assertDatabaseMissing('roles', ['name' => 'super club admin']);
    }
}
