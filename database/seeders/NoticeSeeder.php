<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Content\Models\Notice;
use Modules\Settings\Settings;

/**
 * The starter notifications for the header bell. Runs once ever (a flag in the settings), so notifications the
 * client deletes or rewrites are never brought back by a deploy.
 */
class NoticeSeeder extends Seeder
{
    public function run(): void
    {
        if ((Settings::all()['notices_seeded'] ?? '') === '1' || Notice::query()->exists()) {
            return;
        }

        foreach ([
            [now()->subHours(2), 'New plots released in Block C', 'Limited plots are now open for booking. Book a site visit this week and reserve yours.', '/plot'],
            [now()->subDay(), 'Free consultation, online or in person', 'Pick a time that suits you and talk to a property advisor about plots, flats and payment plans.', '/consultation'],
            [now()->subDays(3), 'The Dhaka Icon City map is live', 'See every plot with its size and live availability, and message us about the ones you like.', '/map'],
            [now()->subDays(6), 'Our office hours', 'We are open Saturday to Thursday, 9:00 AM to 6:00 PM. Message us on WhatsApp any time and we will reply.', ''],
        ] as [$at, $title, $body, $link]) {
            Notice::query()->create(['title' => $title, 'body' => $body, 'link' => $link, 'published' => true, 'published_at' => $at]);
        }
        Settings::save(['notices_seeded' => '1']);
    }
}
