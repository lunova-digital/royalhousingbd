<?php

namespace Modules\Service\Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Service\Database\Seeders\ServiceSeeder;
use Modules\Service\Models\Service;
use Modules\Settings\Settings;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_cards_footer_and_pages_carry_whatsapp_and_call(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(ServiceSeeder::class);

        // Only Lift and Generator are seeded; the home page shows them as marketing cards with WhatsApp (pre-filled) and Call
        $this->assertSame(['lift', 'generator'], Service::query()->ordered()->pluck('slug')->all());
        $home = $this->get('/')->assertOk()->assertSee('Other services')->assertSee('/services/lift', false)->assertSee('/services/generator', false)
            ->assertSee('interested%20in%20your%20Generator%20service', false)->assertSee('tel:+8801700000000', false)->assertSee('Price on request')
            ->assertDontSee('/services/car', false)->assertDontSee('/services/solar', false);
        $home->assertSee('id="services"', false);
        // Not in the nav, the hero or the listing types
        $this->get('/projects')->assertOk()->assertDontSee('href="/services/lift" class="nav-link"', false);

        $this->get('/services/generator')->assertOk()
            ->assertSee('Generator')
            ->assertSee('interested%20in%20your%20Generator%20service', false)
            ->assertSee('data-consult-note="Service: Generator"', false)
            ->assertSee('wa.me/8801700000000', false);
        $this->get('/services/generator?lang=bn')->assertOk()->assertSee('জেনারেটর')->assertSee('অন্যান্য সেবা');
        $this->get('/?lang=bn')->assertOk()->assertSee('কল করুন')->assertSee('অতিরিক্ত সেবা');
    }

    public function test_the_cards_hide_a_button_whose_number_is_not_set(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(ServiceSeeder::class);
        Settings::save(['phone' => '']);

        $this->get('/')->assertOk()->assertDontSee('tel:+8801700000000', false)->assertSee('interested%20in%20your%20Lift%20service', false);
    }

    public function test_old_car_and_solar_services_are_hidden_not_deleted(): void
    {
        $this->seed(DemoSeeder::class);
        foreach (['car', 'solar'] as $slug) {
            Service::query()->create(['slug' => $slug, 'title' => ucfirst($slug), 'active' => true]);
        }
        (require base_path('Modules/Service/Database/Migrations/2026_11_02_000020_hide_car_and_solar_services.php'))->up();

        $this->assertSame(2, Service::query()->where('active', false)->count());
        $this->get('/services/car')->assertNotFound();
    }

    public function test_inactive_services_are_hidden_everywhere(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(ServiceSeeder::class);
        Service::query()->where('slug', 'lift')->update(['active' => false]);

        $this->get('/')->assertDontSee('/services/lift', false);
        $this->get('/services/lift')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/services/lift')->assertSee('/services/generator');
    }

    public function test_admin_manages_services_with_both_languages(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(ServiceSeeder::class);
        $this->actingAs(User::factory()->create());

        $items = Service::query()->ordered()->get()->map->only(['slug', 'title', 'title_bn', 'summary', 'summary_bn', 'description', 'description_bn', 'price', 'price_bn', 'benefits', 'benefits_bn', 'image', 'gallery', 'active'])->all();
        $items[] = ['slug' => '', 'title' => 'Interior design', 'title_bn' => 'ইন্টেরিয়র', 'benefits' => ['One', ' ', 'Two'], 'active' => true];
        $items[0]['active'] = false;
        $this->putJson('/api/admin/services', ['items' => $items])->assertOk()->assertJsonPath('items.2.slug', 'interior-design')->assertJsonPath('items.2.benefits', ['One', 'Two']);

        $this->assertFalse(Service::query()->where('slug', 'lift')->value('active'));
        $items[2]['price'] = 'From ৳ 2 Lakh';
        $this->putJson('/api/admin/services', ['items' => $items])->assertOk()->assertJsonPath('items.2.price', 'From ৳ 2 Lakh');
        // The list is the whole truth: leaving one out deletes it
        $this->putJson('/api/admin/services', ['items' => array_slice($items, 1, 2)])->assertOk();
        $this->assertSame(['generator', 'interior-design'], Service::query()->ordered()->pluck('slug')->all());
        $this->putJson('/api/admin/services', ['items' => [['title' => '']]])->assertUnprocessable();
    }
}
