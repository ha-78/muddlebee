<?php

namespace App\Http\Requests;

use App\Models\MealTag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMealTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tag = $this->route('tag');

        return $tag instanceof MealTag && $this->user()->can('update', $tag);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tag_edit_name' => trim((string) $this->input('tag_edit_name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tag_edit_name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('meal_tags', 'name')
                    ->where('context_id', $this->user()->currentContextId())
                    ->ignore($this->route('tag')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tag_edit_name' => __('meals.tags.name'),
        ];
    }
}
