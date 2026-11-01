<?php

namespace Modules\Content\Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Content\Models\TickerItem;
use Modules\Settings\Settings;
use Tests\TestCase;

class OfferTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): self
    {
        Storage::fake('public');

        return $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
    }

    public function test_the_demo_offer_opens_on_the_home_page_and_the_bar_is_on_every_page(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);

        // Home: the pop-up (every visit), with the way out, and the bar waiting for it
        $this->get('/')->assertOk()->assertSee('data-ticker-wrap', false)->assertSee('data-await', false)
            ->assertSee('class="offer-dialog"', false)->assertSee('New plots released in Block C')->assertSee('See available plots')
            ->assertSee('Maybe later')->assertSee('data-offer-never', false)->assertSee('Don&#039;t show this again', false)
            ->assertSee('href="/plot" data-offer-close', false);
        $this->get('/?lang=bn')->assertOk()->assertSee('এটি আর দেখাবেন না');

        // Other pages: just the bar, ready at once
        foreach (['/about', '/projects'] as $path) {
            $this->get($path)->assertOk()->assertSee('data-ticker-wrap', false)->assertSee('New plots released in Block C')
                ->assertDontSee('offer-dialog', false)->assertDontSee('data-await', false);
        }
    }

    public function test_without_a_popup_there_is_only_the_bar_and_without_announcements_nothing(): void
    {
        Storage::fake('public');
        TickerItem::query()->create(['text' => 'Office closed on Friday', 'active' => true]);
        $this->get('/')->assertOk()->assertSee('Office closed on Friday')->assertDontSee('offer-dialog', false)->assertDontSee('data-await', false);

        TickerItem::query()->delete();
        $this->get('/')->assertOk()->assertDontSee('data-ticker-wrap', false);
    }

    public function test_the_offer_modal_uses_the_image_and_falls_back_to_whatsapp_without_a_link(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        Settings::save(['whatsapp_number' => '8801700000000']);
        TickerItem::query()->where('popup', true)->update(['link' => '', 'image' => 'uploads/site/2026/11/offer.jpg', 'button_text' => '']);

        $this->get('/')->assertOk()->assertSee('/storage/uploads/site/2026/11/offer.jpg', false)->assertSee('class="offer-media"', false)
            ->assertSee('wa.me/8801700000000?text=', false)->assertSee('Chat on WhatsApp');
    }

    public function test_admin_saves_one_popup_with_an_image_and_unused_images_are_removed(): void
    {
        $this->admin();
        Storage::disk('public')->put('uploads/site/2026/11/old.jpg', 'x');
        Storage::disk('public')->put('uploads/site/2026/11/new.jpg', 'x');
        TickerItem::query()->create(['text' => 'Old', 'image' => 'uploads/site/2026/11/old.jpg', 'popup' => true]);

        $rows = [
            ['text' => 'A', 'link' => '/plot', 'active' => true, 'popup' => true, 'image' => 'uploads/site/2026/11/new.jpg', 'title' => ' Eid offer ', 'details' => 'Terms apply', 'button_text' => 'Book'],
            ['text' => 'B', 'link' => '', 'active' => true, 'popup' => true, 'image' => 'https://evil.example/x.jpg', 'title' => '', 'details' => '', 'button_text' => ''],
        ];
        $this->putJson('/api/admin/ticker', ['items' => $rows])->assertOk();

        [$a, $b] = TickerItem::query()->orderBy('sort_order')->get()->all();
        $this->assertTrue($a->popup);
        $this->assertFalse($b->popup);                       // only the first popup counts
        $this->assertSame('Eid offer', $a->title);
        $this->assertSame('uploads/site/2026/11/new.jpg', $a->image);
        $this->assertSame('', $b->image);                    // not an uploaded file
        Storage::disk('public')->assertMissing('uploads/site/2026/11/old.jpg');
        Storage::disk('public')->assertExists('uploads/site/2026/11/new.jpg');
    }

    public function test_the_offer_image_must_be_16_by_9_and_big_enough(): void
    {
        $this->admin();
        $this->postJson('/api/admin/uploads', ['ratio' => '16:9', 'file' => UploadedFile::fake()->image('wide.jpg', 1920, 1080)])->assertCreated();
        $this->postJson('/api/admin/uploads', ['ratio' => '16:9', 'file' => UploadedFile::fake()->image('square.jpg', 1200, 1200)])
            ->assertUnprocessable()->assertJsonValidationErrors('file')->assertJsonPath('errors.file.0', 'Use a 16:9 image, for example 1920×1080. This one is 1200×1200.');
        $this->postJson('/api/admin/uploads', ['ratio' => '16:9', 'file' => UploadedFile::fake()->image('tiny.jpg', 640, 360)])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        // Other uploads are unchanged
        $this->postJson('/api/admin/uploads', ['file' => UploadedFile::fake()->image('any.jpg', 300, 300)])->assertCreated();
    }
}
