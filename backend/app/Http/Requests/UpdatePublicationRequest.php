<?php

namespace App\Http\Requests;

use App\Enums\PublicationType;
use Illuminate\Validation\Rule;

class UpdatePublicationRequest extends StorePublicationRequest
{
    public function rules(): array
    {
        
        $rules = parent::rules();
        foreach (['city_id', 'type', 'title', 'body'] as $field) $rules[$field][0] = 'sometimes';
        $rules['scheduled_at'] = ['nullable', 'date', 'after:now'];
        return $rules;
    }
}
