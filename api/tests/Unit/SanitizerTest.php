<?php

namespace Tests\Unit;

use App\Classes\Sanitizer;
use App\Models\Club;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SanitizerTest extends TestCase
{
    use DatabaseTransactions;

    public static function emptyHtml(): array
    {
        return [['<p></p>'], ['<p><br></p>'], ['<p>&nbsp;</p>'], ["<p> </p>\n<p></p>"]];
    }

    #[DataProvider('emptyHtml')]
    public function test_html_without_visible_content_is_empty(string $html): void
    {
        $this->assertSame('', (new Sanitizer)->get($html));
    }

    public function test_html_with_content_is_kept(): void
    {
        $sanitizer = new Sanitizer;

        $this->assertSame('<p>Join <strong>us</strong></p>', $sanitizer->get('<p>Join <strong>us</strong></p>'));
        $this->assertSame('0', $sanitizer->get('0'));
    }

    public function test_empty_apply_title_of_a_club_is_null(): void
    {
        $club = Club::factory()->create();

        // saved before empty HTML was removed
        DB::table('clubs')->where('id', $club->id)->update(['apply_title' => json_encode(['de' => '<p></p>', 'en' => '<p></p>'])]);
        $this->assertNull($club->refresh()->apply_title);

        $club->update(['apply_title' => ['de' => '<p></p>', 'en' => '<p></p>']]);
        $this->assertNull($club->refresh()->apply_title);
    }
}
