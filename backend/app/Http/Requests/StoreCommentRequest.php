<?php

namespace App\Http\Requests;

class StoreCommentRequest extends ApiFormRequest
{
    public function authorize(): bool { return $this->route('publication')->comments_enabled; }
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
    public function attributes(): array { return ['body' => 'комментарий', 'images' => 'изображения', 'images.*' => 'изображение']; }
}
