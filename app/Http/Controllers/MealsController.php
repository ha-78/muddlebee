<?php

namespace App\Http\Controllers;

use App\Enums\MealStatus;
use App\Http\Requests\PlanMealRequest;
use App\Http\Requests\CreatePlannedMealRequest;
use App\Http\Requests\StoreMealRequest;
use App\Http\Requests\UnplanMealRequest;
use App\Http\Requests\UpdateMealRequest;
use App\Http\Requests\UpdateMealStatusRequest;
use App\Http\Requests\WishMealAgainRequest;
use App\Models\Meal;
use App\Services\CalendarService;
use App\Services\MealService;
use App\Services\MealTagService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MealsController extends Controller
{
    public function index(Request $request, MealService $meals, CalendarService $calendar, MealTagService $tags): View|RedirectResponse
    {
        Gate::authorize('viewAny', Meal::class);

        $user = $request->user();
        $status = MealStatus::fromTab($request->query('status'));
        $tabs = $meals->tabs($user);

        // A hidden tab (Bortvalda with nothing in it, e.g. after restoring the last meal) goes to the wishlist.
        // Keep the flash message from the action that led here.
        if (! in_array($status, $tabs, true)) {
            $request->session()->reflash();

            return to_route('meals.index');
        }

        if ($status === MealStatus::Planned) {
            $days = $calendar->days($user, today(), CalendarService::HORIZON);
            $earlierFrom = today()->subDays((int) config('meals.earlier_days'));
            Collection::make($days->flatMap(fn ($day) => $day->loaded('meals'))->all())->load(['user', 'tag']);

            return view('meals.index', [
                'status' => $status,
                'tabs' => $tabs,
                'tags' => $tags->forUser($user),
                'meals' => collect(),
                'days' => $days,
                'later' => $meals->plannedFrom($user, today()->addDays(CalendarService::HORIZON)),
                'earlier' => $meals->plannedBefore($user, today(), $earlierFrom),
                'hasOlder' => $meals->hasPlannedBefore($user, $earlierFrom),
                'shortlist' => $meals->list($user, MealStatus::Shortlist),
                'highlight' => (string) $request->query('date'),
            ]);
        }

        $sort = in_array($request->query('sort'), MealService::sorts(), true) ? $request->query('sort') : MealService::SORT_NEWEST;
        $direction = $request->query('dir') === MealService::DIR_ASC ? MealService::DIR_ASC : MealService::DIR_DESC;

        return view('meals.index', [
            'status' => $status,
            'tabs' => $tabs,
            'tags' => $status === MealStatus::Wishlist ? $tags->forUser($user) : collect(),
            'sort' => $sort,
            'direction' => $direction,
            'meals' => $meals->list($user, $status, $sort, $direction),
            'shortlist' => $status === MealStatus::Wishlist ? $meals->list($user, MealStatus::Shortlist) : collect(),
        ]);
    }

    /**
     * Every meal planned before today, newest first: the page behind "Visa alla tidigare" on the planner.
     */
    public function history(Request $request, MealService $meals, MealTagService $tags): View
    {
        Gate::authorize('viewAny', Meal::class);

        return view('meals.history', [
            'meals' => $meals->history($request->user(), today()),
            'tags' => $tags->forUser($request->user()),
        ]);
    }

    public function plan(PlanMealRequest $request, Meal $meal, MealService $meals): RedirectResponse|Response
    {
        $meal = $meals->plan($request->user(), $meal, $request->day(), $request->tag());

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back(fallback: route('meals.index', ['status' => 'planned']))
            ->with('status', __('meals.planned_on', ['name' => $meal->name, 'day' => $meal->calendarDate->heading]));
    }

    public function createPlannedMeal(CreatePlannedMealRequest $request, MealService $meals): RedirectResponse
    {
        $meal = $meals->createPlannedMeal($request->user(), $request->validated('new_meal_name'), $request->day(), $request->tag());

        return to_route('meals.index', ['status' => 'planned', 'date' => $meal->calendarDate->datetime])
            ->with('status', __('meals.planned_on', ['name' => $meal->name, 'day' => $meal->calendarDate->heading]));
    }

    public function unplan(UnplanMealRequest $request, Meal $meal, MealService $meals): RedirectResponse|Response
    {
        $meals->unplan($request->user(), $meal);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back(fallback: route('meals.index', ['status' => 'planned']))
            ->with('status', __('meals.unplanned', ['name' => $meal->name]));
    }

    public function again(WishMealAgainRequest $request, Meal $meal, MealService $meals): RedirectResponse
    {
        $meals->wishAgain($request->user(), $meal);

        return back(fallback: route('meals.index', ['status' => 'planned']))
            ->with('status', __('meals.wished_again', ['name' => $meal->name]));
    }

    public function store(StoreMealRequest $request, MealService $meals): RedirectResponse
    {
        $meals->create(
            $request->user(),
            $request->validated('name'),
            $request->validated('recipe_link'),
            $request->validated('comment'),
        );

        return to_route('meals.index')->with('status', __('meals.created'));
    }

    public function update(UpdateMealRequest $request, Meal $meal, MealService $meals): RedirectResponse
    {
        $meals->update(
            $request->user(),
            $meal,
            $request->validated('name'),
            $request->validated('recipe_link'),
            $request->validated('comment'),
            $request->tag(),
        );

        return back(fallback: route('meals.index', ['status' => $meal->status->tab()->value]))
            ->with('status', __('meals.updated'));
    }

    /**
     * "Ta bort alla" on the Bortvalda tab. The tab is hidden when it's empty, so this lands on the wishlist.
     */
    public function destroyDiscarded(Request $request, MealService $meals): RedirectResponse
    {
        Gate::authorize('deleteDiscarded', Meal::class);

        $count = $meals->deleteDiscarded($request->user());

        return to_route('meals.index')
            ->with('status', trans_choice('meals.discarded_deleted', $count, ['count' => $count]));
    }

    public function updateStatus(UpdateMealStatusRequest $request, Meal $meal, MealService $meals): RedirectResponse
    {
        $from = $meal->status;
        $target = $request->target();

        $meals->moveTo($request->user(), $meal, $target);

        return to_route('meals.index', ['status' => $from->tab()->value])
            ->with('status', __('meals.moved.'.$target->value, ['name' => $meal->name]));
    }
}
