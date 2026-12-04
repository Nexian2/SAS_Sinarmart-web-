<?php

declare(strict_types=1);

namespace App\Core;

final class Flash
{
    public static function add(string $type, string $message): void
    {
        session()->push('_flash_messages', [
            'type'    => $type,
            'message' => $message,
        ]);
    }

    public static function pull(): array
    {
        $messages = session()->pull('_flash_messages', []);

        return is_array($messages) ? $messages : [];
    }
}
