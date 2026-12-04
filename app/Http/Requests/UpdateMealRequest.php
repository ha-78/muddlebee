<?php

namespace App\Http\Requests;

use App\Models\Meal;
use App\Models\MealTag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMealRequest extends FormRequest
{
    public function authorize(): bool
    {
        $meal = $this->route('meal');

        return $meal instanceof Meal && $this->user()->can('update', $meal);
    }

    protected function prepareForValidation(): void
    {
        $recipeLink = trim((string) $this->input('recipe_link'));
        $comment = trim((string) $this->input('comment'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'recipe_link' => $recipeLink === '' ? null : $recipeLink,
            'comment' => $comment === '' ? null : $comment,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'recipe_link' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'comment' => ['nullable', 'string', 'max:10000'],
            'tag_id' => ['nullable', 'integer', Rule::exists('meal_tags', 'id')->where('context_id', $this->user()->currentContextId())],
        ];
    }

    /**
     * The tag picked in the sheet for a planned meal: a tag, null for none, or false when the form sent no
     * tag (the meal isn't planned, or the household has no tags). MealService::update() checks the rest.
     */
    public function tag(): MealTag|false|null
    {
        if (! $this->exists('tag_id')) {
            return false;
        }

        $id = $this->validated('tag_id');

        return $id === null ? null : MealTag::query()->find($id);
    }
}
