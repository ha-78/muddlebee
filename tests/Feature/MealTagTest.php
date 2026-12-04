<?php

use App\Enums\Feature;
use App\Enums\MealStatus;
use App\Enums\Role;
use App\Models\CalendarDate;
use App\Models\Context;
use App\Models\Meal;
use App\Models\MealTag;
use App\Models\User;

beforeEach(function () {
    $this->travelTo('2026-11-16 10:00:00');
});

function tagFor(User $user, string $name): MealTag
{
    return MealTag::factory()->create(['name' => $name, 'context_id' => $user->currentContextId()]);
}

function plannedWithTag(User $owner, string $date, ?MealTag $tag, string $name = 'Lasagne'): Meal
{
    $day = CalendarDate::query()->firstOrCreate(['context_id' => $owner->currentContextId(), 'date' => $date]);

    return Meal::factory()->for($owner)->create([
        'name' => $name,
        'context_id' => $owner->currentContextId(),
        'status' => MealStatus::Planned,
        'calendar_date_id' => $day->id,
        'tag_id' => $tag?->id,
        'planned_at' => now(),
    ]);
}

it('asks guests to log in before the tag page', function () {
    $this->get(route('meals.tags.index'))->assertRedirect(route('login'));
    $this->post(route('meals.tags.store'), ['tag_name' => 'Lunch'])->assertRedirect(route('login'));
});

it('shows the tag page and its link to admins only', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $planner = User::factory()->withFeatures(Feature::PlanMeals)->create();
    $member = User::factory()->create();
    $reader = User::factory()->withRole(Role::Reader)->create();

    $this->actingAs($admin)
        ->get(route('meals.index'))
        ->assertSee('href="'.route('meals.tags.index').'"', false)
        ->assertSee(__('meals.tags.manage'));

    $this->actingAs($admin)
        ->get(route('meals.tags.index'))
        ->assertSuccessful()
        ->assertSee(__('meals.tags.new'))
        ->assertSee(__('meals.tags.empty'))
        ->assertSee('data-section="f"', false)
        ->assertDontSee('var(--color-', false);

    // Planners can pick tags when planning, but not manage them.
    foreach ([$planner, $member, $reader] as $user) {
        $this->actingAs($user)
            ->get(route('meals.index'))
            ->assertDontSee('href="'.route('meals.tags.index').'"', false);

        $this->actingAs($user)->get(route('meals.tags.index'))->assertForbidden();
        $this->actingAs($user)->post(route('meals.tags.store'), ['tag_name' => 'Lunch'])->assertForbidden();
    }
});

it('adds, renames and deletes tags in the household', function () {
    $planner = User::factory()->withRole(Role::Admin)->create();

    $this->actingAs($planner)
        ->post(route('meals.tags.store'), ['tag_name' => '  Middag '])
        ->assertRedirect(route('meals.tags.index'))
        ->assertSessionHas('status', __('meals.tags.created'));

    $tag = MealTag::query()->sole();

    expect($tag->name)->toBe('Middag')
        ->and($tag->context_id)->toBe($planner->currentContextId());

    $this->actingAs($planner)
        ->patch(route('meals.tags.update', $tag), ['form' => 'edit-tag', 'tag_edit_id' => $tag->id, 'tag_edit_name' => 'Kvällsmat'])
        ->assertRedirect(route('meals.tags.index'));

    expect($tag->fresh()->name)->toBe('Kvällsmat');

    $meal = plannedWithTag($planner, '2026-11-17', $tag);

    $this->actingAs($planner)
        ->get(route('meals.tags.index'))
        ->assertSee('Kvällsmat')
        ->assertSee(trans_choice('meals.tags.meals_count', 1, ['count' => 1]));

    $this->actingAs($planner)
        ->delete(route('meals.tags.destroy', $tag))
        ->assertRedirect(route('meals.tags.index'));

    expect(MealTag::query()->count())->toBe(0)
        ->and($meal->fresh()->tag_id)->toBeNull()
        ->and($meal->fresh()->status)->toBe(MealStatus::Planned);
});

it('keeps tag names unique within a household only', function () {
    $planner = User::factory()->withRole(Role::Admin)->create();
    tagFor($planner, 'Lunch');
    $elsewhere = Context::query()->create(['name' => 'Annan']);
    $foreign = MealTag::factory()->create(['name' => 'Middag', 'context_id' => $elsewhere->id]);

    $this->actingAs($planner)
        ->post(route('meals.tags.store'), ['tag_name' => 'Lunch'])
        ->assertSessionHasErrors('tag_name');

    $this->actingAs($planner)
        ->post(route('meals.tags.store'), ['tag_name' => 'Middag'])
        ->assertSessionHasNoErrors();

    $this->actingAs($planner)->patch(route('meals.tags.update', $foreign), ['tag_edit_name' => 'X'])->assertForbidden();
    $this->actingAs($planner)->delete(route('meals.tags.destroy', $foreign))->assertForbidden();

    expect(MealTag::query()->where('context_id', $planner->currentContextId())->count())->toBe(2);
});

it('sets a tag when planning and offers the tags in the sheets', function () {
    $planner = User::factory()->withFeatures(Feature::PlanMeals)->create();
    $dinner = tagFor($planner, 'Middag');
    tagFor($planner, 'Lunch');
    $meal = Meal::factory()->for($planner)->create(['name' => 'Tacos', 'status' => MealStatus::Shortlist]);

    $this->actingAs($planner)
        ->get(route('meals.index', ['status' => 'planned']))
        ->assertSuccessful()
        ->assertSeeInOrder([__('meals.tags.none'), 'Middag', 'Lunch'])
        ->assertSee('name="tag_id"', false);

    $this->actingAs($planner)
        ->put(route('meals.plan', $meal), ['date' => '2026-11-18', 'tag_id' => $dinner->id])
        ->assertRedirect();

    expect($meal->fresh()->tag_id)->toBe($dinner->id);

    $this->actingAs($planner)
        ->get(route('meals.index', ['status' => 'planned']))
        ->assertSee('data-meal-tag', false)
        ->assertSeeInOrder(['Tacos', 'Middag']);

    // On the start page a lone meal on its day shows no tag, to save space.
    $this->actingAs($planner)
        ->get(route('home'))
        ->assertSee('Tacos')
        ->assertDontSee('data-meal-tag', false);
});

it('shows tags on the start page only on days with more than one meal', function () {
    $planner = User::factory()->withFeatures(Feature::PlanMeals)->create();
    $lunch = tagFor($planner, 'Lunch');
    $dinner = tagFor($planner, 'Middag');
    plannedWithTag($planner, '2026-11-16', $lunch, 'Soppa');
    plannedWithTag($planner, '2026-11-16', $dinner, 'Lasagne');
    plannedWithTag($planner, '2026-11-17', $dinner, 'Tacos');

    $content = $this->actingAs($planner)
        ->get(route('home'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Lunch', 'Soppa', 'Middag', 'Lasagne', 'Tacos'])
        ->getContent();

    expect(substr_count($content, 'data-meal-tag'))->toBe(2);
});

it('keeps the tag when a meal is dragged to another day, changes it on move, and drops it when unplanned', function () {
    $planner = User::factory()->withFeatures(Feature::PlanMeals)->create();
    $dinner = tagFor($planner, 'Middag');
    $lunch = tagFor($planner, 'Lunch');
    $meal = plannedWithTag($planner, '2026-11-17', $dinner);

    // Drag and drop sends only the day.
    $this->actingAs($planner)->putJson(route('meals.plan', $meal), ['date' => '2026-11-19'])->assertNoContent();
    expect($meal->fresh()->tag_id)->toBe($dinner->id);

    // "Flytta…" on the same day can change only the tag; an empty tag_id removes it.
    $this->actingAs($planner)->put(route('meals.plan', $meal), ['date' => '2026-11-19', 'tag_id' => $lunch->id]);
    expect($meal->fresh()->tag_id)->toBe($lunch->id);

    $this->actingAs($planner)->put(route('meals.plan', $meal), ['date' => '2026-11-20', 'tag_id' => '']);
    expect($meal->fresh()->tag_id)->toBeNull();

    $this->actingAs($planner)->put(route('meals.plan', $meal), ['date' => '2026-11-20', 'tag_id' => $lunch->id]);
    $this->actingAs($planner)->delete(route('meals.unplan', $meal));

    expect($meal->fresh()->status)->toBe(MealStatus::Shortlist)
        ->and($meal->fresh()->tag_id)->toBeNull();
});

it('refuses a tag from another household', function () {
    $planner = User::factory()->withRole(Role::Admin)->create();
    $elsewhere = Context::query()->create(['name' => 'Annan']);
    $foreign = MealTag::factory()->create(['name' => 'Middag', 'context_id' => $elsewhere->id]);
    $meal = Meal::factory()->for($planner)->create(['status' => MealStatus::Shortlist]);

    $this->actingAs($planner)
        ->put(route('meals.plan', $meal), ['date' => '2026-11-18', 'tag_id' => $foreign->id])
        ->assertSessionHasErrors('tag_id');

    $this->actingAs($planner)
        ->post(route('meals.create-planned-meal'), ['new_meal_name' => 'Soppa', 'date' => '2026-11-18', 'tag_id' => $foreign->id])
        ->assertSessionHasErrors('tag_id');

    expect($meal->fresh()->status)->toBe(MealStatus::Shortlist)
        ->and(Meal::query()->where('name', 'Soppa')->exists())->toBeFalse();
});

it('tags a meal written straight onto a day', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $dessert = tagFor($admin, 'Efterrätt');

    $this->actingAs($admin)
        ->post(route('meals.create-planned-meal'), ['form' => 'create-planned-meal', 'new_meal_name' => 'Glass', 'date' => '2026-11-18', 'tag_id' => $dessert->id])
        ->assertRedirect();

    expect(Meal::query()->where('name', 'Glass')->sole()->tag_id)->toBe($dessert->id);
});

it('shows no tag picker when the household has no tags', function () {
    $planner = User::factory()->withFeatures(Feature::PlanMeals)->create();
    Meal::factory()->for($planner)->create(['status' => MealStatus::Shortlist]);

    $this->actingAs($planner)
        ->get(route('meals.index', ['status' => 'planned']))
        ->assertSuccessful()
        ->assertDontSee('name="tag_id"', false)
        ->assertDontSee(__('meals.tags.none'));
});

it('changes a planned meal\'s tag from the edit sheet', function () {
    $planner = User::factory()->withFeatures(Feature::PlanMeals)->create();
    $lunch = tagFor($planner, 'Lunch');
    $dinner = tagFor($planner, 'Middag');
    $meal = plannedWithTag($planner, '2026-11-17', $lunch);

    expect($meal->toEditor())->toMatchArray(['planned' => true, 'tag' => $lunch->id]);

    $this->actingAs($planner)
        ->get(route('meals.index', ['status' => 'planned']))
        ->assertSee('x-show="meal.planned"', false)
        ->assertSee('x-bind:value="meal.tag ?? \'\'"', false);

    $edit = fn (array $extra) => $this->actingAs($planner)
        ->from(route('meals.index', ['status' => 'planned']))
        ->patch(route('meals.update', $meal), ['form' => 'edit-meal', 'meal_id' => $meal->id, 'name' => 'Lasagne', ...$extra])
        ->assertSessionHasNoErrors();

    $edit(['tag_id' => $dinner->id]);
    expect($meal->fresh()->tag_id)->toBe($dinner->id);

    // No tag_id in the form (e.g. no tags in the household): the tag stays.
    $edit(['name' => 'Lasagne al forno']);
    expect($meal->fresh())->name->toBe('Lasagne al forno')->tag_id->toBe($dinner->id);

    $edit(['tag_id' => '']);
    expect($meal->fresh()->tag_id)->toBeNull();
});

it('only lets planners tag planned meals when editing', function () {
    $author = User::factory()->create();
    $tag = tagFor($author, 'Middag');
    $planned = plannedWithTag($author, '2026-11-17', null);
    $wish = Meal::factory()->for($author)->create(['status' => MealStatus::Wishlist]);

    // The author may edit their meal, but without PlanMeals the tag is left alone.
    $this->actingAs($author)
        ->patch(route('meals.update', $planned), ['name' => 'Soppa', 'tag_id' => $tag->id])
        ->assertSessionHasNoErrors();

    expect($planned->fresh())->name->toBe('Soppa')->tag_id->toBeNull();

    // A meal that isn't planned never gets a tag.
    $admin = User::factory()->withRole(Role::Admin)->create();

    $this->actingAs($admin)
        ->patch(route('meals.update', $wish), ['name' => 'Gröt', 'tag_id' => $tag->id])
        ->assertSessionHasNoErrors();

    expect($wish->fresh()->tag_id)->toBeNull();
});
