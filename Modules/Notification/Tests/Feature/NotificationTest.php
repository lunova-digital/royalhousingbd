<?php

namespace Modules\Notification\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Account\Models\Member;
use Modules\Consultation\Availability;
use Modules\Consultation\Mail\ConsultationBooked;
use Modules\Consultation\Models\Consultation;
use Modules\Notification\Jobs\SendNotificationEmail;
use Modules\Notification\Mail\NotificationMail;
use Modules\Notification\Models\AdminNotification;
use Modules\Notification\Models\Lead;
use Modules\Notification\Models\NotificationRule;
use Modules\Notification\Services\ConsultationReminders;
use Tests\TestCase;

/** The admin inbox, the per-event email switches, the contact messages and the reminders. */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-12 09:00', Availability::TIMEZONE));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function book(): void
    {
        $this->postJson('/consultation', ['name' => 'Rahim Uddin', 'phone' => '01712 345678', 'mode' => 'phone', 'topic' => 'Plot', 'date' => '2026-10-13', 'time' => '14:00'])->assertCreated();
    }

    public function test_a_booking_lands_in_the_inbox_and_is_emailed_by_default(): void
    {
        Mail::fake();
        $this->book();

        $this->assertSame(1, AdminNotification::query()->where('event', 'consultation.booked')->count());
        Mail::assertSent(ConsultationBooked::class, fn (ConsultationBooked $m) => $m->hasTo('info@royalhousingbd.com'));
    }

    public function test_turning_the_email_off_keeps_the_inbox_line(): void
    {
        Mail::fake();
        NotificationRule::query()->create(['event' => 'consultation.booked', 'email_enabled' => false, 'inbox_enabled' => true]);
        $this->book();

        Mail::assertNothingSent();
        $this->assertSame(1, AdminNotification::query()->count());
    }

    public function test_turning_the_inbox_off_skips_the_line_but_still_emails(): void
    {
        Mail::fake();
        NotificationRule::query()->create(['event' => 'consultation.booked', 'email_enabled' => true, 'inbox_enabled' => false, 'recipients' => 'boss@example.com, desk@example.com']);
        $this->book();

        $this->assertSame(0, AdminNotification::query()->count());
        Mail::assertSent(ConsultationBooked::class, fn (ConsultationBooked $m) => $m->hasTo('boss@example.com') && $m->hasTo('desk@example.com'));
    }

    public function test_the_email_goes_through_the_queue(): void
    {
        Queue::fake();
        $this->book();

        Queue::assertPushed(SendNotificationEmail::class, fn (SendNotificationEmail $job) => $job->event === 'consultation.booked' && $job->to === ['info@royalhousingbd.com']);
    }

    public function test_a_failing_mailer_never_loses_the_booking(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $this->book();

        $this->assertSame(1, Consultation::query()->count());
        $this->assertSame(1, AdminNotification::query()->count());
    }

    public function test_changing_a_status_notifies_once_and_only_on_change(): void
    {
        Mail::fake();
        $this->book();
        $consultation = Consultation::query()->firstOrFail();
        $this->actingAs(User::factory()->create());

        $this->putJson("/api/admin/consultations/{$consultation->id}", ['admin_notes' => 'called'])->assertOk();
        $this->assertSame(0, AdminNotification::query()->where('event', 'consultation.changed')->count());

        $this->putJson("/api/admin/consultations/{$consultation->id}", ['status' => 'confirmed'])->assertOk();
        $this->assertSame(1, AdminNotification::query()->where('event', 'consultation.changed')->count());
        Mail::assertSent(NotificationMail::class, fn (NotificationMail $m) => str_contains($m->title, 'confirmed'));
    }

    public function test_a_new_member_is_in_the_inbox_but_not_emailed_by_default(): void
    {
        Mail::fake();
        $this->postJson('/register', ['identifier' => 'new@example.com', 'password' => 'password123', 'name' => 'New Person'])->assertSuccessful();

        $this->assertSame(1, AdminNotification::query()->where('event', 'member.registered')->count());
        Mail::assertNothingSent();
    }

    public function test_the_contact_form_stores_a_message_and_tells_the_admin(): void
    {
        Mail::fake();
        $this->postJson('/contact/lead', ['name' => 'Karim', 'phone' => '01811 111111', 'subject' => 'Inquiry', 'message' => 'Is plot 7-29 free?'])->assertCreated();

        $this->assertSame('Karim', Lead::query()->firstOrFail()->name);
        $this->assertSame(1, AdminNotification::query()->where('event', 'lead.received')->count());
        Mail::assertSent(NotificationMail::class, fn (NotificationMail $m) => str_contains($m->title, 'Karim'));
    }

    public function test_contact_messages_are_not_stored_when_the_inbox_for_them_is_off(): void
    {
        NotificationRule::query()->create(['event' => 'lead.received', 'email_enabled' => false, 'inbox_enabled' => false]);
        $this->postJson('/contact/lead', ['name' => 'Karim', 'message' => 'Hello'])->assertNoContent();

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_the_contact_form_is_validated(): void
    {
        $this->postJson('/contact/lead', ['name' => '', 'message' => ''])->assertUnprocessable()->assertJsonValidationErrors(['name', 'message']);
    }

    public function test_reminders_go_out_once_for_bookings_in_the_next_day(): void
    {
        Mail::fake();
        $this->book(); // tomorrow 14:00 Dhaka = 29 hours away: too early
        $this->assertSame(0, ConsultationReminders::send());

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-13 09:00', Availability::TIMEZONE)); // 5 hours before
        $this->assertSame(1, ConsultationReminders::send());
        $this->assertSame(0, ConsultationReminders::send(), 'only once');
        $this->assertSame(1, AdminNotification::query()->where('event', 'consultation.reminder')->count());
    }

    public function test_the_admin_reads_and_clears_the_inbox(): void
    {
        $this->book();
        $this->getJson('/api/admin/notifications')->assertUnauthorized();
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/admin/notifications/unread')->assertJsonPath('unread', 1);
        $id = $this->getJson('/api/admin/notifications')->assertOk()->json('items.0.id');
        $this->postJson("/api/admin/notifications/{$id}/read")->assertJsonPath('unread', 0);
        $this->postJson('/api/admin/notifications/read-all')->assertOk();
        $this->deleteJson("/api/admin/notifications/{$id}")->assertOk();
        $this->assertSame(0, AdminNotification::query()->count());
    }

    public function test_the_admin_saves_the_switches_and_they_are_validated(): void
    {
        $this->actingAs(User::factory()->create());
        $rule = ['event' => 'lead.received', 'email_enabled' => false, 'inbox_enabled' => true, 'recipients' => 'a@example.com; b@example.com'];

        $this->putJson('/api/admin/notifications/rules', ['rules' => [$rule]])->assertOk();
        $this->assertSame('a@example.com, b@example.com', NotificationRule::for('lead.received')->recipients);
        $this->assertFalse(NotificationRule::for('lead.received')->email_enabled);

        $this->putJson('/api/admin/notifications/rules', ['rules' => [['recipients' => 'nope'] + $rule]])->assertUnprocessable();
        $this->putJson('/api/admin/notifications/rules', ['rules' => [['event' => 'made.up'] + $rule]])->assertUnprocessable();
        $this->getJson('/api/admin/notifications/rules')->assertOk()->assertJsonCount(5, 'rules');
    }

    public function test_the_test_email_is_sent_now(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/admin/notifications/rules/lead.received/test')->assertOk();
        Mail::assertSent(NotificationMail::class, fn (NotificationMail $m) => str_starts_with($m->title, 'Test'));
        $this->postJson('/api/admin/notifications/rules/nope/test')->assertNotFound();
    }

    public function test_a_members_bell_remembers_what_they_have_seen(): void
    {
        $member = Member::query()->create(['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'password123']);
        $this->postJson('/account/notices/seen', ['seen' => 1_800_000_000])->assertUnauthorized();

        $this->actingAs($member, 'member')->postJson('/account/notices/seen', ['seen' => 1_800_000_000])->assertNoContent();
        $this->assertSame(1_800_000_000, $member->fresh()->notices_seen_at->timestamp);

        $this->postJson('/account/notices/seen', ['seen' => 1_700_000_000])->assertNoContent();
        $this->assertSame(1_800_000_000, $member->fresh()->notices_seen_at->timestamp, 'it only moves forward');

        $this->get('/')->assertSee('data-notif-seen-url="/account/notices/seen"', false)->assertSee('data-notif-seen="1800000000"', false);
    }

    public function test_old_read_notifications_are_pruned_and_unread_ones_kept(): void
    {
        AdminNotification::query()->create(['event' => 'x', 'title' => 'old read', 'read_at' => now()->subDays(100)]);
        AdminNotification::query()->create(['event' => 'x', 'title' => 'old unread']);
        AdminNotification::query()->create(['event' => 'x', 'title' => 'new read', 'read_at' => now()->subDay()]);

        $this->assertSame(1, AdminNotification::prune());
        $this->assertSame(2, AdminNotification::query()->count());
    }
}
