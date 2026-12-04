<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function attempt(string $username, string $password): bool
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM pengguna WHERE username = :username LIMIT 1');
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();

        if (!$user || (int) $user['aktif'] !== 1) {
            return false;
        }

        if (!self::verifyPassword($password, $user['password_hash'])) {
            return false;
        }

        session()->regenerate();
        session([
            'user_id'       => (int) $user['id'],
            'login_at'      => time(),
            'last_activity' => time(),
        ]);

        self::$user = $user;
        self::$loaded = true;

        return true;
    }

    public static function verifyPassword(string $password, string $storedHash): bool
    {
        $storedHash = trim($storedHash);

        // Data uji menyimpan SHA-256 (64 karakter heksadesimal).
        if (preg_match('/^[a-f0-9]{64}$/i', $storedHash) === 1) {
            return hash_equals(strtolower($storedHash), hash('sha256', $password));
        }

        return password_verify($password, $storedHash);
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }

        self::$loaded = true;

        $userId = session('user_id');
        if (!$userId) {
            return null;
        }

        $lifetime = (int) config('session.lifetime', 120);
        $lastActivity = (int) session('last_activity', 0);

        if ($lifetime > 0 && $lastActivity > 0 && time() - $lastActivity > $lifetime * 60) {
            self::logout();
            return null;
        }

        $statement = Database::connection()->prepare('SELECT * FROM pengguna WHERE id = :id AND aktif = 1 LIMIT 1');
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();

        if (!$user) {
            self::logout();
            return null;
        }

        session(['last_activity' => time()]);
        self::$user = $user;

        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user ? (int) $user['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['peran'] ?? null;
    }

    /**
     * ID baris `pemasok` yang terhubung dengan akun ini (khusus role pemasok).
     */
    public static function supplierId(): ?int
    {
        $id = self::user()['pemasok_id'] ?? null;

        return $id !== null && (int) $id > 0 ? (int) $id : null;
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function logout(): void
    {
        self::$user = null;
        self::$loaded = true;

        session()->flush();
        session()->invalidate();
        session()->regenerateToken();
    }

    public static function homePath(): string
    {
        return self::role() === 'kasir' ? '/kasir' : '/dashboard';
    }
}
