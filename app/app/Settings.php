<?php

namespace App;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Site settings that administrators change in the portal. Mail settings saved here replace the .env values.
 */
final class Settings
{
    public const MAIL = ['mail_host', 'mail_port', 'mail_security', 'mail_username', 'mail_password', 'mail_from_address', 'mail_from_name'];

    /**
     * @return array<string, string|null>
     */
    public static function all(): array
    {
        return Cache::rememberForever('settings', fn () => DB::table('settings')->pluck('value', 'key')->all());
    }

    /**
     * @param  array<string, string|int|null>  $values
     */
    public static function put(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                if ($value === null || $value === '') {
                    DB::table('settings')->where('key', $key)->delete();
                } else {
                    DB::table('settings')->upsert([['key' => $key, 'value' => (string) $value, 'updated_at' => now()]], ['key'], ['value', 'updated_at']);
                }
            }
        });
        Cache::forget('settings');
    }

    /**
     * Whether uploads need a permission record and end date before they can be published. On unless an administrator turns it off.
     */
    public static function permissions(): bool
    {
        try {
            return (self::all()['media_permissions'] ?? '1') === '1';
        } catch (Throwable) {
            return true;
        }
    }

    public static function mailPassword(): ?string
    {
        $stored = self::all()['mail_password'] ?? null;
        try {
            return $stored ? Crypt::decryptString($stored) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Point the SMTP mailer at the saved settings. Without a saved server the .env settings stay in use.
     */
    public static function applyMail(): void
    {
        try {
            $saved = self::all();
        } catch (Throwable) {
            return;
        }
        if (empty($saved['mail_host'])) {
            return;
        }
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => ($saved['mail_security'] ?? '') === 'tls' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => $saved['mail_host'],
            'mail.mailers.smtp.port' => (int) ($saved['mail_port'] ?? 587),
            'mail.mailers.smtp.username' => $saved['mail_username'] ?? null,
            'mail.mailers.smtp.password' => self::mailPassword(),
            'mail.mailers.smtp.url' => null,
            'mail.from.address' => $saved['mail_from_address'] ?? config('mail.from.address'),
            'mail.from.name' => $saved['mail_from_name'] ?? config('mail.from.name'),
        ]);
    }
}
