<?php

namespace Database\Factories;

use App\Models\Context;
use App\Models\MealTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MealTag>
 */
class MealTagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'context_id' => function (): int {
                $id = Context::query()->orderBy('id')->value('id');

                if ($id !== null) {
                    return (int) $id;
                }

                return Context::query()->create([
                    'name' => 'Familjen',
                ])->id;
            },
            'name' => fake()->unique()->word(),
        ];
    }
}
