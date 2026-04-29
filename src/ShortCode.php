<?php

declare(strict_types=1);

namespace Zipline;

/**
 * Generates random, URL-safe short codes using an unambiguous alphabet
 * (no 0/O/1/l/I to keep codes easy to read aloud).
 */
final class ShortCode
{
    private const ALPHABET = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generate(int $length = 6): string
    {
        $max  = strlen(self::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }

    public static function isValid(string $code): bool
    {
        return $code !== ''
            && strlen($code) <= 32
            && strspn($code, self::ALPHABET) === strlen($code);
    }
}
