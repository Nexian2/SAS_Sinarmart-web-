<?php

declare(strict_types=1);

namespace App\Core;

use Illuminate\Http\Exceptions\HttpResponseException;

abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'app'): never
    {
        $data['title'] = $data['title'] ?? config('app.name');
        View::render($view, $data, $layout);
    }

    protected function redirect(string $path): never
    {
        $url = str_starts_with($path, 'http') ? $path : url($path);

        throw new HttpResponseException(redirect()->to($url));
    }

    protected function redirectBack(string $fallback = 'dashboard'): never
    {
        throw new HttpResponseException(redirect()->back()->withInput());
    }

    protected function json(array $payload, int $status = 200): never
    {
        throw new HttpResponseException(response()->json($payload, $status));
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        $value = request()->input($key, $default);

        return is_string($value) ? trim($value) : $value;
    }

    protected function query(string $key, mixed $default = null): mixed
    {
        $value = request()->query($key, $default);

        return is_string($value) ? trim($value) : $value;
    }

    protected function rememberOld(array $data): void
    {
        unset($data['_token'], $data['password'], $data['password_confirm']);
        session(['_old' => $data]);
    }

    protected function flash(string $type, string $message): void
    {
        Flash::add($type, $message);
    }

    protected function expectsJson(): bool
    {
        return request()->expectsJson();
    }

    protected function notFound(string $message = 'Data tidak ditemukan'): never
    {
        View::render('errors.404', [
            'title'   => 'Data Tidak Ditemukan',
            'message' => $message,
        ], Auth::check() ? 'app' : 'auth');
    }

    /**
     * @return array{0: bool, 1: string} [valid, error message]
     */
    protected function validateDate(string $value): array
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        $valid = $date !== false && $date->format('Y-m-d') === $value;

        return [$valid, $valid ? '' : 'Tanggal tidak valid'];
    }
}
