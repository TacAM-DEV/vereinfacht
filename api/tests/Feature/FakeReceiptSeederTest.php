<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\FinanceAccount;
use App\Models\Receipt;
use Database\Seeders\FakeReceiptSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class FakeReceiptSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_receipt_media_is_seeded_outside_local_on_the_configured_media_disk(): void
    {
        $mediaDisk = config('media-library.disk_name');
        Storage::fake($mediaDisk);
        Storage::fake('public');
        $this->app['env'] = 'staging';

        $club = Club::factory()->create();
        FinanceAccount::factory()->create(['club_id' => $club->getKey()]);

        mt_srand(11); // rand() decides which receipts get media
        (new FakeReceiptSeeder())->run();

        $media = Media::where('model_type', (new Receipt())->getMorphClass())->get();

        $this->assertNotEmpty($media, 'no receipt media was seeded');
        $this->assertTrue($media->every(fn (Media $item) => $item->disk === $mediaDisk));
        $this->assertEmpty(Storage::disk('public')->allFiles());
        Storage::disk($mediaDisk)->assertExists($media->first()->getPathRelativeToRoot());
    }
}
