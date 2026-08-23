<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ModerateUserReportRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['decision' => ['required', Rule::in(['block', 'warn', 'dismiss'])], 'note' => ['required_if:decision,block,warn', 'nullable', 'string', 'min:5', 'max:2000']]; }
    public function attributes(): array { return ['decision' => 'решение', 'note' => 'комментарий модератора']; }
}
