<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        if ($value === false) {
            return $_ENV[$key] ?? $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)'   => true,
            'false', '(false)' => false,
            'null', '(null)'   => null,
            'empty', '(empty)' => '',
            default            => $value,
        };
    }
}

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        static $config = null;

        if ($config === null) {
            $config = require BASE_PATH . '/config/config.php';
        }

        if ($key === null) {
            return $config;
        }

        $segments = explode('.', $key);
        $value = $config;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim((string) config('app.url', ''), '/');
        $path = ltrim($path, '/');

        if ($base !== '') {
            return $base . ($path === '' ? '' : '/' . $path);
        }

        return '/' . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('rupiah')) {
    function rupiah(mixed $number, bool $withPrefix = true): string
    {
        $formatted = number_format((float) $number, 0, ',', '.');

        return $withPrefix ? 'Rp' . $formatted : $formatted;
    }
}

if (!function_exists('angka')) {
    function angka(mixed $number): string
    {
        return number_format((float) $number, 0, ',', '.');
    }
}

if (!function_exists('tanggal_id')) {
    function tanggal_id(?string $dateTime, bool $withTime = false, bool $withYear = true): string
    {
        if ($dateTime === null || $dateTime === '' || str_starts_with($dateTime, '0000-00-00')) {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $timestamp = strtotime($dateTime);
        $text = (int) date('j', $timestamp) . ' ' . $bulan[(int) date('n', $timestamp)];

        if ($withYear) {
            $text .= ' ' . date('Y', $timestamp);
        }

        if ($withTime) {
            $text .= ', ' . date('H:i', $timestamp);
        }

        return $text;
    }
}

if (!function_exists('tanggal_input')) {
    function tanggal_input(?string $dateTime, string $fallback = ''): string
    {
        if ($dateTime === null || $dateTime === '') {
            return $fallback;
        }

        return date('Y-m-d', strtotime($dateTime));
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('old_flash')) {
    function old_flash(): array
    {
        $old = session()->pull('_old', []);

        return is_array($old) ? $old : [];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        Flash::add($type, $message);
    }
}

if (!function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'pemilik'      => 'Pemilik',
            'admin_gudang' => 'Admin Gudang',
            'kasir'        => 'Kasir',
            'pemasok'      => 'Pemasok',
            default        => 'Pengguna',
        };
    }
}

if (!function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        $map = [
            'lunas'           => ['success', 'Lunas'],
            'diduga_duplikat' => ['warning', 'Duplikat Terdeteksi'],
            'menunggu'        => ['warning', 'Menunggu'],
            'disetujui'       => ['success', 'Disetujui'],
            'ditolak'         => ['danger', 'Ditolak'],
            'terbuka'         => ['info', 'Terbuka'],
            'ditutup'         => ['muted', 'Ditutup'],
            'aktif'           => ['success', 'Aktif'],
            'nonaktif'        => ['muted', 'Nonaktif'],
            'tunai'              => ['info', 'Tunai'],
            'utang'              => ['warning', 'Utang'],
            'belum_lunas'        => ['warning', 'Belum Lunas'],
            'belum_diklaim'      => ['warning', 'Belum Diklaim'],
            'diklaim'            => ['success', 'Sudah Diklaim'],
            'menunggu_penerimaan' => ['warning', 'Menunggu Penerimaan'],
            'diterima'           => ['success', 'Diterima'],
            'dibatalkan'         => ['danger', 'Dibatalkan'],
            'qris'               => ['orange', 'QRIS'],
            'transfer'           => ['info', 'Transfer'],
            'uang_kembali'       => ['orange', 'Uang Kembali'],
            'tukar_barang'       => ['info', 'Tukar Barang'],
        ];

        [$tone, $label] = $map[$status] ?? ['muted', ucfirst((string) $status)];

        return '<span class="badge badge-' . e($tone) . '">' . e($label) . '</span>';
    }
}

if (!function_exists('audit_value_label')) {
    function audit_value_label(?string $value): string
    {
        $map = [
            'lunas'               => 'Lunas',
            'diduga_duplikat'     => 'Duplikat Terdeteksi',
            'menunggu'            => 'Menunggu',
            'disetujui'           => 'Disetujui',
            'ditolak'             => 'Ditolak',
            'terbuka'             => 'Terbuka',
            'ditutup'             => 'Ditutup',
            'aktif'               => 'Aktif',
            'nonaktif'            => 'Nonaktif',
            'tunai'               => 'Tunai',
            'utang'               => 'Utang',
            'belum_lunas'         => 'Belum Lunas',
            'belum_diklaim'       => 'Belum Diklaim',
            'diklaim'             => 'Sudah Diklaim',
            'menunggu_penerimaan' => 'Menunggu Penerimaan',
            'diterima'            => 'Diterima',
            'dibatalkan'          => 'Dibatalkan',
            'qris'                => 'QRIS',
            'transfer'            => 'Transfer',
            'uang_kembali'        => 'Uang Kembali',
            'tukar_barang'        => 'Tukar Barang',
        ];

        return $map[$value] ?? (string) $value;
    }
}

if (!function_exists('is_route')) {
    function is_route(string $prefix): bool
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim((string) $path, '/');

        return $path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/');
    }
}

if (!function_exists('nav_active')) {
    function nav_active(string $prefix, string $class = 'active'): string
    {
        return is_route($prefix) ? $class : '';
    }
}

if (!function_exists('initials')) {
    function initials(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return '?';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters;
    }
}

if (!function_exists('avatar_url')) {
    /**
     * Pilih avatar berdasarkan jenis kelamin akun. Bila kolom belum tersedia
     * (database lama), gunakan cadangan berbasis peran agar halaman tetap tampil.
     */
    function avatar_url(array $user): string
    {
        $gender = $user['jenis_kelamin'] ?? null;

        if (!in_array($gender, ['L', 'P'], true)) {
            $gender = (($user['peran'] ?? '') === 'kasir') ? 'P' : 'L';
        }

        return asset('img/avatar-' . ($gender === 'P' ? 'female' : 'male') . '.png');
    }
}

if (!function_exists('avatar_img')) {
    function avatar_img(array $user, bool $small = false): string
    {
        $class = $small ? 'avatar sm' : 'avatar';
        $name = e((string) ($user['nama'] ?? 'Pengguna'));

        return '<span class="' . $class . '"><img src="' . e(avatar_url($user)) . '" alt="Avatar ' . $name . '"></span>';
    }
}

if (!function_exists('stock_state')) {
    function stock_state(int|string $stock, int|string $minimum): array
    {
        $stock = (int) $stock;
        $minimum = (int) $minimum;

        if ($stock <= 0) {
            return ['danger', 'Habis'];
        }

        if ($stock <= $minimum) {
            return ['warning', 'Menipis'];
        }

        return ['success', 'Aman'];
    }
}

if (!function_exists('selisih_state')) {
    function selisih_state(mixed $difference): array
    {
        if ($difference === null) {
            return ['muted', 'Belum dihitung'];
        }

        $difference = (float) $difference;

        if (abs($difference) < 0.005) {
            return ['success', 'Pas'];
        }

        return $difference < 0 ? ['danger', 'Kurang'] : ['warning', 'Lebih'];
    }
}

if (!function_exists('icon')) {
    /**
     * Kumpulan ikon SVG inline (gaya Lucide, lisensi ISC).
     */
    function icon(string $name, int $size = 20, string $class = ''): string
    {
        $paths = [
            'dashboard'      => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
            'package'        => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
            'truck'          => '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>',
            'cart'           => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
            'receipt'        => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/>',
            'return'         => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
            'users'          => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'chart'          => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
            'history'        => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
            'shield'         => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
            'logout'         => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/>',
            'menu'           => '<line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/>',
            'close'          => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'search'         => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'plus'           => '<path d="M5 12h14"/><path d="M12 5v14"/>',
            'minus'          => '<path d="M5 12h14"/>',
            'edit'           => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
            'power'          => '<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>',
            'warning'        => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
            'check-circle'   => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
            'x-circle'       => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
            'clock'          => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'arrow-left'     => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
            'arrow-right'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'eye'            => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
            'printer'        => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/>',
            'lock'           => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'unlock'         => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>',
            'wallet'         => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
            'banknote'       => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
            'qris'           => '<rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/>',
            'card'           => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>',
            'chevron-down'   => '<path d="m6 9 6 6 6-6"/>',
            'chevron-left'   => '<path d="m15 18-6-6 6-6"/>',
            'chevron-right'  => '<path d="m9 18 6-6-6-6"/>',
            'bell'           => '<path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>',
            'message'        => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'target'         => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
            'sparkles'       => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>',
            'calendar'       => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
            'filter'         => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
            'download'       => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
            'user'           => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'key'            => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
            'trending-up'    => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
            'package-check'  => '<path d="m16 16 2 2 4-4"/><path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
            'clipboard'      => '<rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
            'coins'          => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>',
            'bag'            => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            'refresh'        => '<path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/>',
            'info'           => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
            'check'          => '<path d="M20 6 9 17l-5-5"/>',
            'external'       => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
            'database'       => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/>',
            'file'           => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
            'store'          => '<path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"/><path d="M2 7h20"/><path d="M22 7v3a2 2 0 0 1-2 2a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"/>',
            'save'           => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
        ];

        $path = $paths[$name] ?? $paths['info'];
        $classAttribute = $class !== '' ? ' class="' . e($class) . '"' : '';

        return '<svg' . $classAttribute . ' width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
    }
}

if (!function_exists('query_string')) {
    function query_string(array $override = []): string
    {
        $params = array_merge($_GET, $override);
        $params = array_filter($params, static fn ($value) => $value !== '' && $value !== null);

        return $params === [] ? '' : '?' . http_build_query($params);
    }
}