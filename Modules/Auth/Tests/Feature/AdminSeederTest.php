<?php

namespace Modules\Auth\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Database\Seeders\AdminUserSeeder;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private function inProduction(string $email, string $password): void
    {
        $this->app['env'] = 'production';
        config(['app.admin.email' => $email, 'app.admin.password' => $password]);
    }

    public function test_production_refuses_a_weak_or_missing_admin_password(): void
    {
        foreach (['', 'password', 'short1'] as $weak) {
            $this->inProduction('owner@example.com', $weak);
            try {
                app(AdminUserSeeder::class)->run();
                $this->fail("Seeded with the weak password [{$weak}].");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('ADMIN_PASSWORD', $e->getMessage());
            }
        }
        $this->assertSame(0, User::count());
    }

    public function test_production_creates_one_admin_from_a_strong_password_and_keeps_it_on_a_second_run(): void
    {
        $this->inProduction('owner@example.com', 'a-long-first-password');
        app(AdminUserSeeder::class)->run();
        app(AdminUserSeeder::class)->run();

        $this->assertSame(1, User::count());
        $this->assertTrue(password_verify('a-long-first-password', User::first()->password));
    }

    public function test_an_existing_admin_is_left_alone_even_when_the_password_setting_is_weak(): void
    {
        User::factory()->create(['email' => 'owner@example.com']);
        $this->inProduction('owner@example.com', '');

        app(AdminUserSeeder::class)->run();

        $this->assertSame(1, User::count());
    }
}
