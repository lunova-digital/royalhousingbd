<?php

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Model;

/** A message sent from the public contact form. */
class Lead extends Model
{
    public const STATUSES = ['new', 'handled'];

    protected $guarded = [];
}
