<?php

namespace App\Support;

class Apr1
{
    public static function make(string $password): string
    {
        $alphabet = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $salt = '';

        for ($i = 0; $i < 8; $i++) {
            $salt .= $alphabet[random_int(0, 63)];
        }

        return self::hash($password, '$apr1$'.$salt.'$');
    }

    public static function check(string $password, string $hash): bool
    {
        if (!str_starts_with($hash, '$apr1$')) {
            return false;
        }

        $computed = self::hash($password, $hash);

        return $computed !== '' && hash_equals($hash, $computed);
    }

    public static function hash(string $password, string $stored): string
    {
        $parts = explode('$', $stored);

        if (count($parts) < 4 || $parts[1] !== 'apr1') {
            return '';
        }

        $salt = substr($parts[2], 0, 8);
        $length = strlen($password);
        $context = $password.'$apr1$'.$salt;
        $binary = pack('H32', md5($password.$salt.$password));

        for ($i = $length; $i > 0; $i -= 16) {
            $context .= substr($binary, 0, min(16, $i));
        }

        for ($i = $length; $i > 0; $i >>= 1) {
            $context .= ($i & 1) ? "\0" : $password[0];
        }

        $binary = pack('H32', md5($context));

        for ($i = 0; $i < 1000; $i++) {
            $next = ($i & 1) ? $password : $binary;

            if ($i % 3) {
                $next .= $salt;
            }

            if ($i % 7) {
                $next .= $password;
            }

            $next .= ($i & 1) ? $binary : $password;
            $binary = pack('H32', md5($next));
        }

        return '$apr1$'.$salt.'$'.self::encode($binary);
    }

    private static function encode(string $binary): string
    {
        $to64 = static function (int $value, int $count): string {
            $alphabet = './0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
            $output = '';

            while (--$count >= 0) {
                $output .= $alphabet[$value & 0x3f];
                $value >>= 6;
            }

            return $output;
        };

        $bytes = array_values(unpack('C*', $binary));

        return $to64(($bytes[0] << 16) | ($bytes[6] << 8) | $bytes[12], 4)
            .$to64(($bytes[1] << 16) | ($bytes[7] << 8) | $bytes[13], 4)
            .$to64(($bytes[2] << 16) | ($bytes[8] << 8) | $bytes[14], 4)
            .$to64(($bytes[3] << 16) | ($bytes[9] << 8) | $bytes[15], 4)
            .$to64(($bytes[4] << 16) | ($bytes[10] << 8) | $bytes[5], 4)
            .$to64($bytes[11], 2);
    }
}
