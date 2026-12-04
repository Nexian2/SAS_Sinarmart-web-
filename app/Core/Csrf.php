<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        return (string) session()->token();
    }

    public static function check(?string $token): bool
    {
        $sessionToken = session()->token();

        return is_string($sessionToken)
            && is_string($token)
            && $token !== ''
            && hash_equals($sessionToken, $token);
    }
}
