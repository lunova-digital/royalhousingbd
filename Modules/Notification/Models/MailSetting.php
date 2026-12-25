<?php

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Model;

/** The admin's SMTP server. The password is encrypted at rest (it uses APP_KEY, so keep that key when moving the site). */
class MailSetting extends Model
{
    public const ENCRYPTIONS = ['tls', 'ssl', 'none'];

    protected $guarded = [];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'port' => 'integer', 'password' => 'encrypted'];
    }

    /** The one row, or an empty unsaved one. */
    public static function current(): self
    {
        return self::query()->first() ?? new self(['enabled' => false, 'port' => 587, 'encryption' => 'tls']);
    }

    /** A mailer config for Laravel: `ssl` is implicit TLS ("smtps"), `tls` and `none` start plain and upgrade when the server offers it. */
    public function mailerConfig(): array
    {
        return [
            'transport' => 'smtp',
            'scheme' => $this->encryption === 'ssl' ? 'smtps' : 'smtp',
            'host' => (string) $this->host,
            'port' => (int) $this->port,
            'username' => $this->username ?: null,
            'password' => $this->password ?: null,
            'timeout' => 15,
            'local_domain' => config('mail.mailers.smtp.local_domain'),
        ];
    }
}
