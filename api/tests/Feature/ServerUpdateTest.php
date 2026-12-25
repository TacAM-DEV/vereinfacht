<?php

namespace Tests\Feature;

use App\Enums\ServerUpdateStatusEnum;
use App\Filament\Pages\ServerUpdatePage;
use App\Models\Club;
use App\Models\ServerUpdate;
use App\Models\ServerUpdateCheck;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class ServerUpdateTest extends TestCase
{
    use DatabaseTransactions;

    private const OLD = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    private const NEW = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.commit' => self::OLD]);
    }

    private function actingAsSuperAdmin(): User
    {
        $club = Club::factory()->create();
        $user = User::factory()->create();
        $user->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($club);

        return $user;
    }

    private function createCheck(array $attributes = []): ServerUpdateCheck
    {
        return ServerUpdateCheck::create($attributes + [
            'branch' => 'main',
            'latest_commit' => self::NEW,
            'changes' => [['commit' => self::NEW, 'date' => '2026-12-25', 'subject' => '<script>alert(1)</script>']],
            'checked_at' => now(),
        ]);
    }

    private function claim(): string
    {
        Artisan::call('app:server-update', ['action' => 'claim']);

        return trim(Artisan::output());
    }

    public function test_only_super_admins_can_open_the_page(): void
    {
        $this->actingAs(User::factory()->create());
        $this->assertFalse(ServerUpdatePage::canAccess());

        $this->actingAsSuperAdmin();
        Livewire::test(ServerUpdatePage::class)->assertOk();
    }

    public function test_super_admin_can_request_an_update_once(): void
    {
        $user = $this->actingAsSuperAdmin();
        $this->createCheck();

        Livewire::test(ServerUpdatePage::class)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertActionVisible('update')
            ->callAction('update')
            ->assertActionHidden('update');

        $update = ServerUpdate::sole();
        $this->assertSame(ServerUpdateStatusEnum::PENDING, $update->status);
        $this->assertSame($user->id, $update->user_id);
        $this->assertSame(self::OLD, $update->from_commit);
    }

    public function test_no_update_without_newer_version_or_active_script(): void
    {
        $this->actingAsSuperAdmin();
        Livewire::test(ServerUpdatePage::class)->assertActionHidden('update');

        $check = $this->createCheck(['latest_commit' => self::OLD]);
        Livewire::test(ServerUpdatePage::class)->assertActionHidden('update');

        $check->update(['latest_commit' => self::NEW, 'checked_at' => now()->subHour()]);
        Livewire::test(ServerUpdatePage::class)->assertActionHidden('update');
    }

    public function test_script_claims_a_request_once_and_reports_the_result(): void
    {
        $update = ServerUpdate::create(['status' => ServerUpdateStatusEnum::PENDING]);

        $this->assertSame((string) $update->id, $this->claim());
        $this->assertSame('', $this->claim());

        $this->artisan('app:server-update', ['action' => 'report', 'id' => $update->id, '--step' => 'build'])->assertSuccessful();
        $this->assertSame('build', $update->refresh()->step);
        $this->assertNull($update->finished_at);

        $this->artisan('app:server-update', [
            'action' => 'report', 'id' => $update->id, '--status' => 'succeeded', '--to' => self::NEW,
        ])->assertSuccessful();
        $this->assertSame(ServerUpdateStatusEnum::SUCCEEDED, $update->refresh()->status);
        $this->assertSame(self::NEW, $update->to_commit);
        $this->assertNotNull($update->finished_at);
    }

    public function test_old_requests_expire(): void
    {
        $update = ServerUpdate::create(['status' => ServerUpdateStatusEnum::PENDING]);
        $update->forceFill(['created_at' => now()->subMinutes(61)])->save();

        $this->assertSame('', $this->claim());
        $this->assertSame(ServerUpdateStatusEnum::EXPIRED, $update->refresh()->status);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->artisan('app:server-update', ['action' => 'nonsense'])->assertFailed();
        $this->artisan('app:server-update', ['action' => 'check', '--branch' => 'main', '--latest' => 'main; rm'])->assertFailed();
        $this->artisan('app:server-update', ['action' => 'report', 'id' => 999999])->assertFailed();
    }
}
