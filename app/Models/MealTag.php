<?php

namespace App\Models;

use Database\Factories\MealTagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A household's tag for planned meals, such as lunch, dinner or dessert. A planned meal can have one.
 */
#[Fillable(['context_id', 'name'])]
class MealTag extends Model
{
    /** @use HasFactory<MealTagFactory> */
    use HasFactory;

    /**
     * Tags in the user's household, in the order they were added.
     *
     * @param  Builder<MealTag>  $query
     * @return Builder<MealTag>
     */
    public function scopeForContext(Builder $query, User $user): Builder
    {
        return $query->where($query->qualifyColumn('context_id'), $user->currentContextId())
            ->orderBy($query->qualifyColumn('id'));
    }

    /**
     * @return BelongsTo<Context, $this>
     */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class);
    }

    /**
     * @return HasMany<Meal, $this>
     */
    public function meals(): HasMany
    {
        return $this->hasMany(Meal::class, 'tag_id');
    }

    /**
     * What the "Ändra tagg" sheet needs (see x-meals.edit-tag-sheet).
     *
     * @return array{id: int, action: string, name: string}
     */
    public function toEditor(): array
    {
        return [
            'id' => $this->getKey(),
            'action' => route('meals.tags.update', $this),
            'name' => $this->name,
        ];
    }
}
