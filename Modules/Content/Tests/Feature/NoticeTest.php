<?php

namespace Modules\Content\Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\NoticeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Content\Models\Notice;
use Tests\TestCase;

class NoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_has_notifications_in_the_bell_on_every_page_for_guests(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);

        $this->assertSame(4, Notice::query()->count());
        foreach (['/', '/about', '/projects'] as $path) {
            $this->get($path)->assertOk()->assertSee('data-notif-open', false)->assertSee('data-notif-badge', false)
                ->assertSee('New plots released in Block C')->assertSee('The Dhaka Icon City map is live')->assertSee('Our office hours')
                ->assertSee('data-notif-t=', false)->assertSee('href="/plot"', false);
        }
        $this->get('/?lang=bn')->assertOk()->assertSee('নোটিফিকেশন');
    }

    public function test_the_starter_notifications_are_seeded_once_and_never_brought_back(): void
    {
        $this->seed(NoticeSeeder::class);
        $this->assertSame(4, Notice::query()->count());

        Notice::query()->delete();
        $this->seed(NoticeSeeder::class);                // a deploy must not undo the client's deletes
        $this->assertSame(0, Notice::query()->count());
        $this->get('/')->assertOk()->assertSee('You&#039;re all caught up', false);
    }

    public function test_only_published_notices_show_and_a_page_without_any_says_so(): void
    {
        Notice::query()->create(['title' => 'Visible one', 'published' => true, 'published_at' => now()]);
        Notice::query()->create(['title' => 'Hidden draft', 'published' => false]);

        $this->get('/')->assertOk()->assertSee('Visible one')->assertDontSee('Hidden draft');
    }

    public function test_admin_manages_notices_and_only_publishing_raises_the_red_number(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));

        $this->putJson('/api/admin/notices', ['items' => [
            ['title' => 'First', 'body' => 'One', 'link' => '/plot', 'published' => true],
            ['title' => 'Draft', 'body' => '', 'link' => '', 'published' => false],
        ]])->assertOk()->assertJsonCount(2, 'items');

        [$first, $draft] = [Notice::query()->where('title', 'First')->first(), Notice::query()->where('title', 'Draft')->first()];
        $this->assertNotNull($first->published_at);
        $this->assertNull($draft->published_at);

        // Editing a published notice keeps its time (no new red number)
        $this->travel(2)->days();
        $this->putJson('/api/admin/notices', ['items' => [
            ['id' => $first->id, 'title' => 'First, edited', 'body' => 'One', 'link' => '/plot', 'published' => true],
            ['id' => $draft->id, 'title' => 'Draft', 'body' => '', 'link' => '', 'published' => true],   // now published: news
        ]])->assertOk();
        $this->assertTrue($first->refresh()->published_at->equalTo($first->published_at));
        $this->assertSame('First, edited', $first->title);
        $this->assertTrue($draft->refresh()->published_at->greaterThan($first->published_at));

        // Unpublish, then publish again: news again
        $stamp = $draft->published_at;
        $this->travel(1)->days();
        $this->putJson('/api/admin/notices', ['items' => [['id' => $first->id, 'title' => 'First, edited', 'published' => true], ['id' => $draft->id, 'title' => 'Draft', 'published' => false]]])->assertOk();
        $this->get('/')->assertDontSee('>Draft<', false);
        $this->putJson('/api/admin/notices', ['items' => [['id' => $first->id, 'title' => 'First, edited', 'published' => true], ['id' => $draft->id, 'title' => 'Draft', 'published' => true]]])->assertOk();
        $this->assertTrue($draft->refresh()->published_at->greaterThan($stamp));

        // Rows left out are deleted; a title is required
        $this->putJson('/api/admin/notices', ['items' => [['id' => $first->id, 'title' => 'First, edited', 'published' => true]]])->assertOk();
        $this->assertSame(1, Notice::query()->count());
        $this->putJson('/api/admin/notices', ['items' => [['title' => '', 'published' => true]]])->assertUnprocessable();
    }

    public function test_the_about_page_no_longer_repeats_the_footer_call_to_action(): void
    {
        $this->get('/about')->assertOk()->assertDontSee('Let us help you find the right place');
    }
}
