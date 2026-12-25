<?php

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One line in the admin inbox. */
class AdminNotification extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'array', 'read_at' => 'datetime'];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /** Read lines older than 90 days go; unread ones stay until someone sees them. */
    public static function prune(): int
    {
        return self::query()->whereNotNull('read_at')->where('read_at', '<', now()->subDays(90))->delete();
    }
}
