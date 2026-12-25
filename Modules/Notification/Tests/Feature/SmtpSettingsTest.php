<?php

namespace Modules\Notification\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Notification\Models\MailSetting;
use Modules\Notification\Services\MailConfig;
use Tests\TestCase;

/** The email server the admin saves in the panel. */
class SmtpSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return $overrides + ['enabled' => true, 'host' => 'mail.example.com', 'port' => 465, 'encryption' => 'ssl', 'username' => 'info@example.com', 'password' => 'S3cret-pass!', 'from_address' => 'info@example.com', 'from_name' => 'Royal Housing'];
    }

    public function test_only_the_admin_can_see_or_change_it(): void
    {
        $this->getJson('/api/admin/notifications/smtp')->assertUnauthorized();
        $this->putJson('/api/admin/notifications/smtp', $this->payload())->assertUnauthorized();
        $this->postJson('/api/admin/notifications/smtp/test', $this->payload() + ['to' => 'a@example.com'])->assertUnauthorized();
    }

    public function test_it_is_saved_encrypted_and_the_password_never_comes_back(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->putJson('/api/admin/notifications/smtp', $this->payload())->assertOk()
            ->assertJsonPath('smtp.host', 'mail.example.com')
            ->assertJsonPath('smtp.has_password', true);
        $this->assertStringNotContainsString('S3cret-pass!', $response->getContent());
        $this->assertStringNotContainsString('S3cret-pass!', $this->getJson('/api/admin/notifications/smtp')->getContent());

        $raw = DB::table('mail_settings')->value('password');
        $this->assertNotSame('S3cret-pass!', $raw, 'the column holds ciphertext');
        $this->assertSame('S3cret-pass!', MailSetting::current()->password);
    }

    public function test_an_empty_password_keeps_the_stored_one_and_clear_removes_it(): void
    {
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/admin/notifications/smtp', $this->payload())->assertOk();

        $this->putJson('/api/admin/notifications/smtp', $this->payload(['password' => '', 'host' => 'smtp.other.com']))->assertOk();
        $this->assertSame('S3cret-pass!', MailSetting::current()->password);
        $this->assertSame('smtp.other.com', MailSetting::current()->host);

        $this->putJson('/api/admin/notifications/smtp', $this->payload(['password' => '', 'clear_password' => true]))->assertOk()->assertJsonPath('smtp.has_password', false);
    }

    public function test_it_is_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->putJson('/api/admin/notifications/smtp', $this->payload(['host' => '']))->assertUnprocessable()->assertJsonValidationErrors(['host']);
        $this->putJson('/api/admin/notifications/smtp', $this->payload(['host' => 'https://mail.example.com:465']))->assertUnprocessable()->assertJsonValidationErrors(['host']);
        $this->putJson('/api/admin/notifications/smtp', $this->payload(['port' => 99999]))->assertUnprocessable()->assertJsonValidationErrors(['port']);
        $this->putJson('/api/admin/notifications/smtp', $this->payload(['encryption' => 'starttls']))->assertUnprocessable()->assertJsonValidationErrors(['encryption']);
        $this->putJson('/api/admin/notifications/smtp', $this->payload(['from_address' => 'nope']))->assertUnprocessable()->assertJsonValidationErrors(['from_address']);
        // Switched off, an incomplete form may still be saved.
        $this->putJson('/api/admin/notifications/smtp', ['enabled' => false, 'port' => 587, 'encryption' => 'tls'])->assertOk();
    }

    public function test_when_switched_on_it_replaces_the_env_mailer(): void
    {
        config(['mail.default' => 'log']);
        MailConfig::apply();
        $this->assertSame('log', config('mail.default'), 'nothing saved: .env is used');

        MailSetting::query()->create(['enabled' => false, 'host' => 'mail.example.com', 'port' => 465, 'encryption' => 'ssl', 'from_address' => 'info@example.com']);
        MailConfig::apply();
        $this->assertSame('log', config('mail.default'), 'saved but switched off');

        MailSetting::query()->update(['enabled' => true]);
        MailConfig::apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('mail.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('info@example.com', config('mail.from.address'));
    }

    public function test_starttls_uses_the_plain_scheme(): void
    {
        $this->assertSame('smtp', (new MailSetting(['host' => 'h', 'port' => 587, 'encryption' => 'tls']))->mailerConfig()['scheme']);
    }

    public function test_the_test_email_reports_the_real_error_without_saving(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->postJson('/api/admin/notifications/smtp/test', $this->payload(['host' => '127.0.0.1', 'port' => 1, 'encryption' => 'none']) + ['to' => 'me@example.com'])
            ->assertUnprocessable();
        $this->assertStringStartsWith('The email could not be sent', $response->json('message'));
        $this->assertStringNotContainsString('S3cret-pass!', $response->getContent());
        $this->assertSame(0, MailSetting::query()->count(), 'a test never saves');

        $this->postJson('/api/admin/notifications/smtp/test', $this->payload() + ['to' => 'not-an-email'])->assertUnprocessable()->assertJsonValidationErrors(['to']);
    }

    public function test_the_rules_screen_reports_the_effective_mailer(): void
    {
        $this->actingAs(User::factory()->create());
        MailSetting::query()->create(['enabled' => true, 'host' => 'mail.example.com', 'port' => 587, 'encryption' => 'tls', 'from_address' => 'info@example.com']);
        MailConfig::apply();

        $this->getJson('/api/admin/notifications/rules')->assertOk()->assertJsonPath('mailer', 'smtp');
    }
}
