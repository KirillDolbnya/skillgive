<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AuthUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'initData' => [
                'bail',
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (str_contains((string) $value, '[') || preg_match('/(^|&)[^&=]*%5B/i', (string) $value) === 1) {
                        $fail('Вложенные параметры в initData не поддерживаются.');

                        return;
                    }

                    if (substr_count((string) $value, '&') > 50) {
                        $fail('Превышено допустимое количество параметров.');

                        return;
                    }

                    parse_str((string) $value, $parsed);

                    foreach ($parsed as $item) {
                        if (! is_string($item)) {
                            $fail('Некорректный формат параметров initData.');

                            return;
                        }
                    }

                    if (! isset($parsed['auth_date'], $parsed['hash']) || ! ctype_digit($parsed['auth_date']) || preg_match('/^[a-f0-9]{64}$/i', $parsed['hash']) !== 1) {
                        $fail('Строка initData имеет неверный формат или неполные данные.');
                    }
                },
            ],
        ];
    }
}
