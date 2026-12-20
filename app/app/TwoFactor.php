<?php

namespace App;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Time-based one-time passwords (RFC 6238: SHA-1, 30 seconds, 6 digits) and single-use recovery codes.
 */
final class TwoFactor
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(): string
    {
        return self::encode(random_bytes(20));
    }

    public static function encode(string $binary): string
    {
        $bits = '';
        foreach (str_split($binary) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper((string) preg_replace('/[^A-Za-z2-7]/', '', $secret))) as $char) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }

    public static function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::decode($secret), true);
        $offset = ord($hash[19]) & 0xF;
        $number = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16) | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Accept the current code or one 30-second step either side, each only once per user.
     */
    public static function verify(string $secret, string $code, int $userId): bool
    {
        $code = (string) preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return false;
        }
        $now = intdiv(now()->getTimestamp(), 30);
        foreach ([0, -1, 1] as $drift) {
            if (hash_equals(self::code($secret, $now + $drift), $code)) {
                return Cache::add("two-factor:$userId:".($now + $drift), true, 120);
            }
        }

        return false;
    }

    public static function uri(string $email, string $secret): string
    {
        return 'otpauth://totp/'.rawurlencode('EmWeBe:'.$email).'?'.http_build_query(['secret' => $secret, 'issuer' => 'EmWeBe', 'digits' => 6, 'period' => 30]);
    }

    /**
     * Render the setup address as an inline SVG QR code. SVG needs no image extension on the host.
     */
    public static function qr(string $uri): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($uri);

        return trim(preg_replace('/^<\?xml[^>]*>\s*/', '', $svg));
    }

    /**
     * @return array{0: list<string>, 1: list<string>} Plain codes to show once, and their hashes to store.
     */
    public static function recoveryCodes(): array
    {
        $plain = array_map(fn () => implode('-', str_split(bin2hex(random_bytes(5)), 5)), range(1, 8));

        return [$plain, array_map(fn ($code) => Hash::make($code), $plain)];
    }

    public static function useRecoveryCode(User $user, string $code): bool
    {
        $code = strtolower(trim($code));
        $stored = $user->two_factor_recovery ?? [];
        foreach ($stored as $index => $hash) {
            if (preg_match('/^[0-9a-f]{5}-[0-9a-f]{5}$/', $code) && Hash::check($code, $hash)) {
                unset($stored[$index]);
                $user->two_factor_recovery = array_values($stored);
                $user->save();

                return true;
            }
        }

        return false;
    }

    public static function enabled(User $user): bool
    {
        return Settings::twoFactor() !== 'off' && $user->two_factor_confirmed_at !== null && $user->two_factor_secret;
    }

    public static function requiredFor(User $user): bool
    {
        return $user->admin && Settings::twoFactor() === 'required';
    }
}
