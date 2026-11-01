<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Content\Models\Concerns\HasTranslations;

/** One notice in the header's notification bell (admin: Homepage → Notifications). */
class Notice extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public static array $translatable = ['title', 'body'];

    public static function translationGroup(): string
    {
        return 'notice';
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'published_at' => 'datetime'];
    }
}
