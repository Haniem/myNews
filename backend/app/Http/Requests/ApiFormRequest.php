<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ApiFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(['message' => 'Проверьте правильность заполнения формы.', 'errors' => $validator->errors()], 422));
    }

    public function messages(): array
    {
        return [
            'required' => 'Поле «:attribute» обязательно.', 'required_if' => 'Поле «:attribute» обязательно.',
            'string' => 'Поле «:attribute» должно быть текстом.', 'email' => 'Введите корректный email.',
            'url' => 'Введите полный адрес, например https://example.ru.', 'min.string' => 'Поле «:attribute» должно содержать не меньше :min символов.',
            'max.string' => 'Поле «:attribute» не должно превышать :max символов.', 'max.file' => 'Файл «:attribute» слишком большой. Максимум :max КБ.',
            'max.array' => 'Можно выбрать не больше :max элементов.', 'image' => 'Файл «:attribute» должен быть изображением.',
            'file' => 'Не удалось прочитать файл «:attribute».', 'mimes' => 'Формат файла «:attribute» не поддерживается.',
            'integer' => 'Поле «:attribute» должно быть целым числом.', 'numeric' => 'Поле «:attribute» должно быть числом.',
            'exists' => 'Выбранное значение поля «:attribute» не найдено.', 'unique' => 'Такое значение поля «:attribute» уже используется.',
            'confirmed' => 'Пароли не совпадают.', 'after' => 'Дата «:attribute» должна быть позже :date.',
            'between' => 'Значение поля «:attribute» вне допустимого диапазона.', 'distinct' => 'В поле «:attribute» есть повторяющиеся значения.',
            'regex' => 'Поле «:attribute» заполнено в неверном формате.', 'in' => 'Выбрано недопустимое значение поля «:attribute».',
        ];
    }
}
