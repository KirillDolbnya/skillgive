<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateServiceSubmissionRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string', 'max:3000'],
            'price' => ['sometimes', 'integer', 'min:1'],
            'category_id' => ['sometimes', 'integer', 'min:1'],
            'images' => ['sometimes', 'list', 'min:1', 'max:10'],
            'images.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->hasAny(['title', 'description', 'price', 'category_id', 'images'])) {
                    $validator->errors()->add('payload', 'Необходимо указать хотя бы одно поле для обновления.');
                }
            },
        ];
    }

    /**
     * @return list<int>
     */
    public function imageIds(): array
    {
        /** @var list<int> $ids */
        $ids = $this->validated('images', []);

        return $ids;
    }
}
