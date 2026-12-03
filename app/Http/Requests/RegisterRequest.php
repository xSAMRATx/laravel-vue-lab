<?php

/*
 * RegisterRequest — the rules for a new account (level 46).
 * Flow: POST /api/register → these rules run first → wrong data = 422 with errors per field
 *       → Vue shows them under each input. Only valid data reaches AuthController@register.
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone may try to register
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            // unique:users = no second account with the same email
            'email' => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            // confirmed = the form must also send password_confirmation with the same value
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email already has an account. Try logging in.',
            'password.confirmed' => 'The two passwords are not the same.',
        ];
    }
}
