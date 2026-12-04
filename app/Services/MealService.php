<?php

namespace App\Services;

use App\Enums\MealStatus;
use App\Models\Meal;
use App\Models\MealRating;
use App\Models\MealTag;
use Carbon\CarbonInterface;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MealService
{
    public const SORT_NEWEST = 'newest';

    public const SORT_RATING = 'rating';

    public const SORT_COUNT = 'count';

    /** Highest, most or newest first (the default). */
    public const DIR_DESC = 'desc';

    /** The same order turned around: lowest, fewest or oldest first. */
    public const DIR_ASC = 'asc';

    /**
     * The wishlist's sort options, in the order the switch shows them.
     *
     * @return list<string>
     */
    public static function sorts(): array
    {
        return [self::SORT_NEWEST, self::SORT_RATING, self::SORT_COUNT];
    }

    public function __construct(private CalendarService $calendar) {}

    /**
     * @return Collection<int, Meal>
     */
    /**
     * The meals with one status, newest first. The wishlist also loads each meal's average rating,
     * number of ratings and the user's own rating, and can be sorted by rating ("rating": highest
     * first, unrated counting as 3, then most ratings, then newest) or by number of ratings ("count":
     * most first, then highest rated, then newest). $direction "asc" turns the whole order around
     * (oldest, lowest or fewest first). Other statuses load no ratings and only follow the direction.
     */
    public function list(User $user, MealStatus $status, string $sort = self::SORT_NEWEST, string $direction = self::DIR_DESC): Collection
    {
        $direction = $direction === self::DIR_ASC ? 'asc' : 'desc';

        $query = Meal::query()
            ->with('user')
            ->forContext($user)
            ->where('status', $status);

        if ($status === MealStatus::Wishlist) {
            // withAvg/withCount first: they add meals.* to the select, which addSelect alone would not.
            $query->withAvg('ratings', 'rating')
                ->withCount('ratings')
                ->addSelect([
                    'my_rating' => MealRating::query()
                        ->select('rating')
                        ->whereColumn('meal_id', $query->qualifyColumn('id'))
                        ->where('user_id', $user->getKey())
                        ->limit(1),
                ]);

            if ($sort === self::SORT_RATING) {
                $query->orderByRaw('coalesce(ratings_avg_rating, ?) '.$direction, [MealRatingService::DEFAULT_STARS])
                    ->orderBy('ratings_count', $direction);
            }

            if ($sort === self::SORT_COUNT) {
                $query->orderBy('ratings_count', $direction)
                    ->orderByRaw('coalesce(ratings_avg_rating, ?) '.$direction, [MealRatingService::DEFAULT_STARS]);
            }
        }

        return $query->orderBy($query->qualifyColumn('id'), $direction)->get();
    }

    /**
     * The tabs to show on the meals page, in order. "Bortvalda" is left out while the household
     * has no discarded meals.
     *
     * @return list<MealStatus>
     */
    public function tabs(User $user): array
    {
        $hasDiscarded = Meal::query()
            ->forContext($user)
            ->where('status', MealStatus::Discarded)
            ->exists();

        return array_values(array_filter(
            MealStatus::tabs(),
            fn (MealStatus $tab): bool => $tab !== MealStatus::Discarded || $hasDiscarded,
        ));
    }

    public function create(User $owner, string $name, ?string $recipeLink, ?string $comment): Meal
    {
        if (! $owner->can('create', Meal::class)) {
            throw new AuthorizationException;
        }

        return $owner->meals()->create([
            'context_id' => $owner->currentContextId(),
            'name' => $name,
            'recipe_link' => $recipeLink,
            'comment' => $comment,
            'status' => MealStatus::Wishlist,
        ]);
    }

    public function moveTo(User $actor, Meal $meal, MealStatus $target): void
    {
        if (! $actor->can('move', $meal)) {
            throw new AuthorizationException;
        }

        if (! $meal->status->canMoveTo($target)) {
            throw ValidationException::withMessages([
                'status' => __('meals.move_refused'),
            ]);
        }

        $meal->update(['status' => $target]);
    }

    /**
     * Planned meals on days from $from (inclusive), soonest first.
     *
     * @return Collection<int, Meal>
     */
    public function plannedFrom(User $user, CarbonInterface $from): Collection
    {
        return $this->planned($user)
            ->join('calendar_dates', 'calendar_dates.id', '=', 'meals.calendar_date_id')
            ->where('calendar_dates.date', '>=', $from->toDateString())
            ->orderBy('calendar_dates.date')
            ->orderBy('meals.planned_at')
            ->orderBy('meals.id')
            ->select('meals.*')
            ->get();
    }

    /**
     * Planned meals on days from $from up to (not including) $before, newest first.
     * The planner's "Planerat tidigare" list (config meals.earlier_days).
     *
     * @return Collection<int, Meal>
     */
    public function plannedBefore(User $user, CarbonInterface $before, CarbonInterface $from): Collection
    {
        return $this->plannedBeforeQuery($user, $before)
            ->where('calendar_dates.date', '>=', $from->toDateString())
            ->get();
    }

    /**
     * Whether any meal is planned on a day before $before (the planner then links to the history page).
     */
    public function hasPlannedBefore(User $user, CarbonInterface $before): bool
    {
        return $this->plannedBeforeQuery($user, $before)->exists();
    }

    /**
     * Every meal planned on a day before $before, newest first, a page at a time: the history page.
     *
     * @return LengthAwarePaginator<int, Meal>
     */
    public function history(User $user, CarbonInterface $before, int $perPage = 30): LengthAwarePaginator
    {
        return $this->plannedBeforeQuery($user, $before)->paginate($perPage)->withQueryString();
    }

    /**
     * @return Builder<Meal>
     */
    private function plannedBeforeQuery(User $user, CarbonInterface $before): Builder
    {
        return $this->planned($user)
            ->join('calendar_dates', 'calendar_dates.id', '=', 'meals.calendar_date_id')
            ->where('calendar_dates.date', '<', $before->toDateString())
            ->orderByDesc('calendar_dates.date')
            ->orderByDesc('meals.planned_at')
            ->orderByDesc('meals.id')
            ->select('meals.*');
    }

    /**
     * Change a meal's name, recipe link and comment. Its status and day stay as they are.
     */
    public function update(User $actor, Meal $meal, string $name, ?string $recipeLink, ?string $comment, MealTag|false|null $tag = false): Meal
    {
        if (! $actor->can('update', $meal)) {
            throw new AuthorizationException;
        }

        $changes = [
            'name' => $name,
            'recipe_link' => $recipeLink,
            'comment' => $comment,
        ];

        // A planned meal's tag can be changed here too, by those who may plan; false leaves it as it is.
        if ($tag !== false && $meal->status === MealStatus::Planned && $actor->can('plan', $meal)) {
            $changes['tag_id'] = $tag?->getKey();
        }

        $meal->update($changes);

        return $meal;
    }

    /**
     * Put a shortlisted meal on a day, or move a planned meal to another day.
     * The old day is removed if it is left empty.
     * $tag sets the meal's tag (null: no tag); false keeps the tag it has, as when it is dragged to another day.
     */
    public function plan(User $actor, Meal $meal, CarbonInterface $day, MealTag|false|null $tag = false): Meal
    {
        if (! $actor->can('plan', $meal)) {
            throw new AuthorizationException;
        }

        if (! in_array($meal->status, [MealStatus::Shortlist, MealStatus::Planned], true)) {
            throw ValidationException::withMessages([
                'meal' => __('meals.plan_refused'),
            ]);
        }

        return DB::transaction(function () use ($actor, $meal, $day, $tag): Meal {
            $oldDate = $meal->calendarDate;
            $newDate = $this->calendar->findOrCreate($actor, $day);
            $tagId = $tag === false ? $meal->tag_id : $tag?->getKey();

            if ($oldDate?->is($newDate)) {
                // Same day: only the tag can change.
                if ((int) $meal->tag_id !== (int) $tagId) {
                    $meal->update(['tag_id' => $tagId]);
                }

                return $meal;
            }

            $meal->update([
                'status' => MealStatus::Planned,
                'calendar_date_id' => $newDate->getKey(),
                'tag_id' => $tagId,
                'planned_at' => now(),
            ]);

            if ($oldDate !== null) {
                $this->calendar->pruneIfEmpty($oldDate);
            }

            return $meal->setRelation('calendarDate', $newDate);
        });
    }

    /**
     * Delete every discarded meal in the actor's household from the database (their ratings go with them).
     * Returns how many were deleted.
     */
    public function deleteDiscarded(User $actor): int
    {
        if (! $actor->can('deleteDiscarded', Meal::class)) {
            throw new AuthorizationException;
        }

        return Meal::query()
            ->forContext($actor)
            ->where('status', MealStatus::Discarded)
            ->delete();
    }

    /**
     * Write a new meal straight onto a day, without the wishlist and the shortlist on the way.
     */
    public function createPlannedMeal(User $actor, string $name, CarbonInterface $day, ?MealTag $tag = null): Meal
    {
        if (! $actor->can('createPlannedMeal', Meal::class)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $name, $day, $tag): Meal {
            $date = $this->calendar->findOrCreate($actor, $day);

            $meal = $actor->meals()->create([
                'context_id' => $actor->currentContextId(),
                'name' => $name,
                'status' => MealStatus::Planned,
                'calendar_date_id' => $date->getKey(),
                'tag_id' => $tag?->getKey(),
                'planned_at' => now(),
            ]);

            return $meal->setRelation('calendarDate', $date);
        });
    }

    /**
     * Take a planned meal off its day and put it back on the shortlist. Its tag goes with the day.
     */
    public function unplan(User $actor, Meal $meal): void
    {
        if (! $actor->can('plan', $meal)) {
            throw new AuthorizationException;
        }

        if ($meal->status !== MealStatus::Planned) {
            throw ValidationException::withMessages([
                'meal' => __('meals.unplan_refused'),
            ]);
        }

        DB::transaction(function () use ($meal): void {
            $oldDate = $meal->calendarDate;

            $meal->update([
                'status' => MealStatus::Shortlist,
                'calendar_date_id' => null,
                'tag_id' => null,
                'planned_at' => null,
            ]);

            if ($oldDate !== null) {
                $this->calendar->pruneIfEmpty($oldDate);
            }
        });
    }

    /**
     * A new wish with the same name, link and comment as a planned meal.
     */
    public function wishAgain(User $actor, Meal $meal): Meal
    {
        if (! $actor->can('wishAgain', $meal)) {
            throw new AuthorizationException;
        }

        return $this->create($actor, $meal->name, $meal->recipe_link, $meal->comment);
    }

    /**
     * @return Builder<Meal>
     */
    private function planned(User $user): Builder
    {
        return Meal::query()
            ->with(['user', 'calendarDate', 'tag'])
            ->forContext($user)
            ->where('meals.status', MealStatus::Planned);
    }
}
