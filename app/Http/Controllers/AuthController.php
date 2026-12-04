<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->render('auth.login', [
            'title' => 'Login — Sinar Mart',
        ], 'auth');
    }

    public function login(): void
    {
        $username = (string) $this->input('username', '');
        $password = (string) $this->input('password', '');

        // Pembatasan percobaan login sederhana (5 kali per menit).
        $attempts = session('_login_attempts', []);
        $attempts = array_values(array_filter($attempts, static fn ($time) => $time > time() - 60));

        if (count($attempts) >= 5) {
            $this->flash('danger', 'Terlalu banyak percobaan login. Tunggu satu menit lalu coba lagi');
            $this->rememberOld(['username' => $username]);
            $this->redirect('login');
        }

        if ($username === '' || $password === '') {
            $this->flash('danger', 'Username dan password harus diisi');
            $this->rememberOld(['username' => $username]);
            $this->redirect('login');
        }

        if (!Auth::attempt($username, $password)) {
            $attempts[] = time();
            session(['_login_attempts' => $attempts]);
            $this->flash('danger', 'Username atau password salah, atau akun sedang nonaktif');
            $this->rememberOld(['username' => $username]);
            $this->redirect('login');
        }

        session()->forget('_login_attempts');
        $this->flash('success', 'Selamat datang, ' . Auth::user()['nama']);

        $intended = session('_intended');
        session()->forget('_intended');

        if (is_string($intended) && $intended !== '' && str_starts_with($intended, '/')) {
            $this->redirect($intended);
        }

        $this->redirect(Auth::homePath());
    }

    public function logout(): void
    {
        Auth::logout();
        $this->flash('success', 'Berhasil keluar dari sistem');
        $this->redirect('login');
    }
}