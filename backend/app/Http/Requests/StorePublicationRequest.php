<?php

namespace App\Http\Requests;

use App\Enums\PublicationType;
use Illuminate\Validation\Rule;

class StorePublicationRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'district_id' => ['nullable', 'integer', Rule::exists('districts', 'id')->where('city_id', $this->integer('city_id'))],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'type' => ['required', Rule::enum(PublicationType::class)],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'body' => ['required', 'string', 'min:20', 'max:20000'],
            'body_html' => ['nullable', 'string', 'max:60000'],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpeg,png,webp,gif,mp4,webm,pdf,doc,docx,xls,xlsx,txt,zip', 'max:25600'],
            'category' => ['nullable', 'string', 'max:80'],
            'event' => ['required_if:type,event', 'array'],
            'event.starts_at' => ['required_if:type,event', 'date', 'after:now'],
            'event.ends_at' => ['nullable', 'date', 'after:event.starts_at'],
            'event.venue' => ['required_if:type,event', 'string', 'max:255'],
            'event.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'event.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event.capacity' => ['nullable', 'integer', 'min:1'],
        ];
    }
    public function attributes(): array { return ['city_id' => 'населённый пункт', 'district_id' => 'округ', 'type' => 'тип публикации', 'title' => 'заголовок', 'body' => 'содержание', 'body_html' => 'форматированный текст', 'cover' => 'обложка', 'attachments' => 'вложения', 'attachments.*' => 'вложение', 'category' => 'категория', 'event.starts_at' => 'начало мероприятия', 'event.ends_at' => 'окончание мероприятия', 'event.venue' => 'место проведения', 'event.capacity' => 'количество мест']; }
}
