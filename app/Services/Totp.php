<?php

namespace App\Services;

class Totp
{
    public static function secret(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $s = '';
        for ($i = 0; $i < 32; $i++) {
            $s .= $alphabet[random_int(0, 31)];
        }

return $s;
    }

    public static function code(string $secret, int $step, int $digits = 6): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($secret) as $c) {
            $v = strpos($alphabet, $c);
            if ($v === false) {
                throw new \InvalidArgumentException('Invalid TOTP secret');
            }$bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
        }$key = '';
        for ($i = 0; $i + 8 <= strlen($bits); $i += 8) {
            $key .= chr(bindec(substr($bits, $i, 8)));
        }
        $h = hash_hmac('sha1', pack('N2', intdiv($step, 4294967296), $step % 4294967296), $key, true);
        $o = ord($h[19]) & 15;
        $n = unpack('N', substr($h, $o, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($n % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    public static function step(string $secret, string $code, ?int $last = null): ?int
    {
        if (! preg_match('/^\d{6}$/D', $code)) {
            return null;
        }$step = intdiv(time(), 30);
        foreach ([$step, $step - 1, $step + 1] as $n) {
            if (($last === null || $n > $last) && hash_equals(self::code($secret,$n),$code)) {
                return $n;
            }
        }

return null;
    }
}
