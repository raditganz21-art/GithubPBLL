<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetService;
use RuntimeException;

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
        return $this->renderPage('auth/forgot-password', ['title' => 'Lupa Kata Sandi']);
    }

    public function send(Request $request): Response
    {
        $data = (new ForgotPasswordRequest($request))->validate();
        $email = (string) $data['email'];

        try {
            $this->resetService->request($email);
        } catch (RuntimeException $exception) {
            app()->session()->flash('_errors', ['email' => [$exception->getMessage()]]);
            app()->session()->flash('_old', ['email' => $email]);

            return $this->redirect(url('/lupa-sandi'));
        }

        app()->session()->flash('status', 'Kode OTP telah dikirim. Periksa email Anda.');

        return $this->redirect(url('/atur-sandi?email=' . rawurlencode($email)));
    }

    public function showReset(Request $request): Response
    {
        $email = (string) $request->input('email', '');

        if ($email === '') {
            return $this->redirect(url('/lupa-sandi'));
        }

        return $this->renderPage('auth/reset-password', [
            'title' => 'Atur Ulang Kata Sandi',
            'email' => $email,
        ]);
    }

    public function update(Request $request): Response
    {
        $data = (new ResetPasswordRequest($request))->validate();
        $this->resetService->reset(
            (string) $data['email'],
            (string) $data['otp'],
            (string) $data['password'],
        );

        app()->session()->flash('status', 'Kata sandi berhasil diperbarui. Silakan masuk.');

        return $this->redirect(url('/masuk'));
    }
}
