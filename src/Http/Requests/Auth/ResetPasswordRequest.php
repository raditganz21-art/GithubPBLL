<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\FormRequest;

final class ResetPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required|email|max:190',
            'otp' => 'required|string|min:6|max:6',
            'password' => 'required|string|min:8|max:255|confirmed',
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => 'email',
            'otp' => 'kode OTP',
            'password' => 'kata sandi baru',
        ];
    }
}