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
Schedule::call(fn () => Artisan::call('queue:prune-failed', ['--hours' => 168]))->name('prune-failed-jobs')->daily();

// No always-on worker (shared hosting): the scheduler runs the queue for up to a minute, every minute.
if (config('queue.from_scheduler')) {
    // In-process (not a child command): shared hosts often switch off proc_open, which a child process needs.
    Schedule::call(fn () => Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3]))->name('queue-drain')->everyMinute()->withoutOverlapping(5);
}
