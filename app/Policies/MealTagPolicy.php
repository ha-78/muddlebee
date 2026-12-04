<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\MealTag;
use App\Models\User;

/**
 * Meal tags (lunch, dinner, …) belong to the household. Only admins add, rename and delete them;
 * everyone who may plan meals can pick them when planning.
 */
class MealTagPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role->atLeast(Role::Admin);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, MealTag $tag): bool
    {
        return $this->viewAny($actor) && (int) $tag->context_id === $actor->currentContextId();
    }

    public function delete(User $actor, MealTag $tag): bool
    {
        return $this->update($actor, $tag);
    }
}
