<?php

namespace App\Http\Requests;

use App\Models\Meal;
use App\Models\MealTag;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlanMealRequest extends FormRequest
{
    public function authorize(): bool
    {
        $meal = $this->route('meal');

        return $meal instanceof Meal && $this->user()->can('plan', $meal);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
            'date' => __('meals.date'),
            'tag_id' => __('meals.tags.label'),
        ];
    }

    /**
     * The tag to give the meal: a tag, null for none, or false when the request says nothing about it
     * (dragging a meal to another day keeps its tag).
     */
    public function tag(): MealTag|false|null
    {
        if (! $this->exists('tag_id')) {
            return false;
        }

        $id = $this->validated('tag_id');

        return $id === null ? null : MealTag::query()->find($id);
    }

    public function day(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->validated('date'), config('app.timezone'))->startOfDay();
    }
}
