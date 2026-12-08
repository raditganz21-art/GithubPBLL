<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetService;

final class PasswordResetController extends Controller
{
    public function __construct(
        View $view,
        private readonly PasswordResetService $resetService,
    ) {
        parent::__construct($view);
    }

    public function showRequest(): Response
    {
        return $this->renderPage('auth/forgot-password', [
            'title' => 'Lupa Kata Sandi (Kode OTP)',
        ]);
    }

    public function send(Request $request): Response
    {
        $data = (new ForgotPasswordRequest($request))->validate();
        $email = mb_strtolower(trim((string) $data['email']));

        $this->resetService->request($email);

        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        $_SESSION['password_reset_email'] = $email;

        app()->session()->flash('status', 'Kode OTP 6-digit telah dikirim ke email Anda melalui Brevo. Periksa kotak masuk atau folder spam.');

        return $this->redirect(url('/atur-sandi?email=' . rawurlencode($email)));
    }

    public function showReset(Request $request): Response
    {
        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        $route = (array) $request->attribute('route', []);
        $email = trim((string) $request->input('email', $_SESSION['password_reset_email'] ?? ''));

        return $this->renderPage('auth/reset-password', [
            'title' => 'Verifikasi Kode OTP & Kata Sandi Baru',
            'token' => (string) ($route['token'] ?? ''),
            'email' => $email,
        ]);
    }

    public function update(Request $request): Response
    {
        $data = (new ResetPasswordRequest($request))->validate();
        $role = $this->resetService->reset(
            (string) $data['email'],
            (string) $data['otp'],
            (string) $data['password'],
        );

        if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
            @session_start();
        }
        unset($_SESSION['password_reset_email']);

        app()->session()->flash('status', 'Kata sandi berhasil diperbarui menggunakan OTP. Silakan masuk.');

        return $this->redirect(url($role === 'provider' ? '/organizer/login' : '/masuk'));
    }
}