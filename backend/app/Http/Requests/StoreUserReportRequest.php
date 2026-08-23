<?php

namespace App\Http\Requests;

class StoreUserReportRequest extends ApiFormRequest
{
    public function authorize(): bool { return (int) $this->user()->id !== (int) $this->route('user')->id; }
    public function rules(): array { return ['reason' => ['required', 'string', 'min:10', 'max:2000'], 'publication_id' => ['nullable', 'exists:publications,id'], 'comment_id' => ['nullable', 'exists:comments,id']]; }
    public function attributes(): array { return ['reason' => 'причина жалобы', 'publication_id' => 'публикация', 'comment_id' => 'комментарий']; }
}
