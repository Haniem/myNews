<?php

namespace App\Http\Requests;

class UpdateCommentRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['body' => ['required', 'string', 'min:2', 'max:3000']]; }
}
