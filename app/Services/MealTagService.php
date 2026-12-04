<?php

namespace App\Services;

use App\Models\MealTag;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

class MealTagService
{
    /**
     * The household's tags, in the order they were added.
     *
     * @return Collection<int, MealTag>
     */
    public function forUser(User $user): Collection
    {
        return MealTag::query()->forContext($user)->get();
    }

    public function create(User $actor, string $name): MealTag
    {
        if (! $actor->can('create', MealTag::class)) {
            throw new AuthorizationException;
        }

        return MealTag::query()->create([
            'context_id' => $actor->currentContextId(),
            'name' => $name,
        ]);
    }

    public function rename(User $actor, MealTag $tag, string $name): MealTag
    {
        if (! $actor->can('update', $tag)) {
            throw new AuthorizationException;
        }

        $tag->update(['name' => $name]);

        return $tag;
    }

    /**
     * Planned meals with the tag keep their day and lose the tag (tag_id is set to null by the database).
     */
    public function delete(User $actor, MealTag $tag): void
    {
        if (! $actor->can('delete', $tag)) {
            throw new AuthorizationException;
        }

        $tag->delete();
    }
}
