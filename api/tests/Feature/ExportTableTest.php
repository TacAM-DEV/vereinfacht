<?php

namespace Tests\Feature;

use App\Actions\Export\ExportDivisionResource;
use App\Models\Club;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExportTableTest extends TestCase
{
    use DatabaseTransactions;

    public function test_table_export_headers_are_translated(): void
    {
        $club = Club::factory()->create();
        setPermissionsTeamId($club);
        $divisions = Division::factory()->count(1)->create(['club_id' => $club->getKey()]);

        $expected = [
            'de' => 'ID,Titel,"Erstellt am","Aktualisiert am"',
            'en' => 'ID,Title,"Created At","Updated At"',
        ];

        foreach ($expected as $locale => $header) {
            app()->setLocale($locale);
            $file = (new ExportDivisionResource())->execute($divisions, 'divisions');

            $this->assertSame($header, trim(strtok(file_get_contents($file), "\n")));
            unlink($file);
        }
    }

    public function test_export_routes_use_the_requested_or_preferred_locale(): void
    {
        $club = Club::factory()->create();
        setPermissionsTeamId($club);
        $user = User::factory()->create(['preferred_locale' => 'en']);
        $user->assignRole('club admin');
        Sanctum::actingAs($user);

        // a validation error (missing ids) is answered in the active locale
        // headers are passed per request – withHeaders() would keep them for later requests
        $message = fn (array $headers) => $this
            ->post('/api/v1/export/table', ['resourceName' => 'divisions'], $headers + ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->json('message');

        $german = $message(['Accept-Language' => 'de']);
        $english = $message(['Accept-Language' => 'en']);

        $this->assertNotSame($german, $english);
        $this->assertSame($english, $message([]), 'without a header the preferred locale (en) is used');

        $user->update(['preferred_locale' => 'de']);
        Sanctum::actingAs($user->fresh());
        $this->assertSame($german, $message([]), 'without a header the preferred locale (de) is used');
        $this->assertSame($english, $message(['Accept-Language' => 'en']), 'the header wins over the preferred locale');
    }
}
