<?php

namespace App\Http\Requests;

class SchedulePublicationRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['scheduled_at' => ['required', 'date', 'after:now']]; }
}
