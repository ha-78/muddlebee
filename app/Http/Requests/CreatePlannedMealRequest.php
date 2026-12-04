<?php

namespace App\Http\Requests;

use App\Models\Meal;
use App\Models\MealTag;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new meal written straight onto a day in the planner's "pick-meal" sheet.
 */
class CreatePlannedMealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('createPlannedMeal', Meal::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'new_meal_name' => trim((string) $this->input('new_meal_name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'new_meal_name' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'tag_id' => ['nullable', 'integer', Rule::exists('meal_tags', 'id')->where('context_id', $this->user()->currentContextId())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'new_meal_name' => __('meals.new_meal'),
            'date' => __('meals.date'),
            'tag_id' => __('meals.tags.label'),
        ];
    }

    public function tag(): ?MealTag
    {
        $id = $this->validated('tag_id');

        return $id === null ? null : MealTag::query()->find($id);
    }

    public function day(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->validated('date'), config('app.timezone'))->startOfDay();
    }
}
