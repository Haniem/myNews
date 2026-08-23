<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

class LoginRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']]; }
    public function attributes(): array { return ['email' => 'email', 'password' => 'пароль']; }
}
