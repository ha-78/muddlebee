<?php

namespace App\Http\Requests;

use App\Models\MealTag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMealTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MealTag::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tag_name' => trim((string) $this->input('tag_name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tag_name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('meal_tags', 'name')->where('context_id', $this->user()->currentContextId()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tag_name' => __('meals.tags.name'),
        ];
    }
}
