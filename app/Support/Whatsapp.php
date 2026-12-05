<?php

namespace App\Support;

class Whatsapp
{
    public static function normalize(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\+?[0-9 ()-]+$/', trim($value))) {
            return null;
        }
        $number = preg_replace('/\D/', '', $value);
        if (str_starts_with($number, '08')) {
            $number = '62'.substr($number, 1);
        }

        return preg_match('/^628\d{8,11}$/', $number) ? $number : null;
    }

    public static function adminUrl(): ?string
    {
        $number = self::normalize(config('wevsnap.whatsapp'));

        return $number ? 'https://wa.me/'.$number : null;
    }
}
