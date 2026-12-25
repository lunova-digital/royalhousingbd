<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Modules\Notification\Models\AdminNotification;
use Modules\Notification\Services\ConsultationReminders;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Background work: the queue worker sends the notification emails; these run from `schedule:run` (every minute on the server).
Schedule::call(fn () => ConsultationReminders::send())->name('consultation-reminders')->everyFifteenMinutes()->withoutOverlapping();
Schedule::call(fn () => AdminNotification::prune())->name('prune-notifications')->daily();
Schedule::command('queue:prune-failed --hours=168')->daily();
