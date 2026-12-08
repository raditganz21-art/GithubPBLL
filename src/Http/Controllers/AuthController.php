<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function __construct(
        View $view,
        private readonly AuthService $authService,
        private readonly Auth $auth,
        private readonly Session $session,
    ) {
        parent::__construct($view);
    }

    public function showLogin(Request $request): Response
    {
        return $this->renderPage('auth/login', [
            'title' => 'Masuk',
            'next' => $this->safeNext($request->input('next')),
        ]);
    }

    public function login(Request $request): Response
    {
        $data = (new LoginRequest($request))->validate();
        $this->authService->login(
            (string) $data['email'],
            (string) $data['password'],
            (bool) ($data['remember'] ?? false),
            $request->ip(),
        );

        return $this->redirect($this->destination($this->safeNext($data['next'] ?? null)));
    }

    public function showRegister(Request $request): Response
    {
        return $this->renderPage('auth/register', [
            'title' => 'Daftar Akun',
            'next' => $this->safeNext($request->input('next')),
        ]);
    }

    public function register(Request $request): Response
    {
        $data = (new RegisterRequest($request))->validate();
        $user = $this->authService->registerUser($data);
        $this->auth->login($user, false);
        $this->session->flash(
            'status',
            'Akun baru berhasil dibuat! Selamat datang di CompHub, Anda sekarang dapat membuka detail dan menyimpan kegiatan.',
        );

        return $this->redirect($this->destination($this->safeNext($data['next'] ?? null)));
    }

    public function logout(Request $request): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $wasOrganizer = ! empty($_SESSION['organizer_user_id']) || ($this->auth->role() === \App\Enums\UserRole::Provider);
        unset(
            $_SESSION['organizer_user_id'],
            $_SESSION['organizer_profile_id'],
            $_SESSION['organizer_name'],
        );

        $this->authService->logout();

        return $this->redirect(url($wasOrganizer ? '/organizer/login' : '/'));
    }

    private function destination(string $next): string
    {
        $role = $this->auth->role();

        if ($role === \App\Enums\UserRole::Provider) {
            return url('/organizer/dashboard');
        }

        if ($next !== '') {
            return url($next);
        }

        return url($role === \App\Enums\UserRole::Admin ? '/admin' : '/dasbor');
    }

    private function safeNext(mixed $next): string
    {
        if (! is_string($next) || $next === '') {
            return '';
        }

        $decoded = rawurldecode($next);

        if (! str_starts_with($next, '/') || str_starts_with($next, '//')
            || ! str_starts_with($decoded, '/') || str_starts_with($decoded, '//')
            || str_contains($next, '\\') || str_contains($decoded, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $next) === 1
            || preg_match('/[\x00-\x1F\x7F]/', $decoded) === 1
            || preg_match('#^[a-z][a-z0-9+.-]*:#i', $next) === 1
        ) {
            return '';
        }

        return $next;
    }
}