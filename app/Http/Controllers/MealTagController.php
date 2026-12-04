<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMealTagRequest;
use App\Http\Requests\UpdateMealTagRequest;
use App\Models\MealTag;
use App\Services\MealTagService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The "Taggar" page under Måltider: the household's tags for planned meals.
 */
class MealTagController extends Controller
{
    public function index(Request $request, MealTagService $tags): View
    {
        Gate::authorize('viewAny', MealTag::class);

        return view('meals.tags', [
            'tags' => $tags->forUser($request->user())->loadCount('meals'),
        ]);
    }

    public function store(StoreMealTagRequest $request, MealTagService $tags): RedirectResponse
    {
        $tags->create($request->user(), $request->validated('tag_name'));

        return to_route('meals.tags.index')->with('status', __('meals.tags.created'));
    }

    public function update(UpdateMealTagRequest $request, MealTag $tag, MealTagService $tags): RedirectResponse
    {
        $tags->rename($request->user(), $tag, $request->validated('tag_edit_name'));

        return to_route('meals.tags.index')->with('status', __('meals.tags.updated'));
    }

    public function destroy(Request $request, MealTag $tag, MealTagService $tags): RedirectResponse
    {
        Gate::authorize('delete', $tag);

        $tags->delete($request->user(), $tag);

        return to_route('meals.tags.index')->with('status', __('meals.tags.deleted'));
    }
}
