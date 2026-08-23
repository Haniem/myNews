<?php

namespace App\Http\Requests;

class UpdateProfileRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'telegram' => ['nullable', 'string', 'max:100', 'regex:/^@?[A-Za-z0-9_]{5,32}$/'],
            'website' => ['nullable', 'url', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'region_ids' => ['nullable', 'array', 'max:20'],
            'region_ids.*' => ['integer', 'distinct', 'exists:regions,id'],
            'city_ids' => ['nullable', 'array', 'max:50'],
            'city_ids.*' => ['integer', 'distinct', 'exists:cities,id'],
        ];
    }
    public function attributes(): array { return ['name' => 'имя', 'bio' => 'о себе', 'phone' => 'телефон', 'telegram' => 'Telegram', 'website' => 'сайт', 'avatar' => 'аватар', 'region_ids' => 'области', 'city_ids' => 'города']; }
}
