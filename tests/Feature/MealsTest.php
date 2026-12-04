<?php

use App\Enums\Feature;
use App\Enums\MealStatus;
use App\Enums\Role;
use App\Models\Context;
use App\Models\Meal;
use App\Models\User;

it('asks guests to log in before meals', function () {
    $this->get(route('meals.index'))
        ->assertRedirect(route('login'));

    $this->post(route('meals.store'), [
        'name' => 'Pasta',
        'comment' => 'Med citron',
    ])->assertRedirect(route('login'));
});

it('shows the meals page with tabs and the wish card in the meals color', function () {
    $this->actingAs(User::factory()->withFeatures(Feature::AddMealsToWishlist)->create())
        ->get(route('meals.index'))
        ->assertSuccessful()
        ->assertSee('data-section="f"', false)
        ->assertSee('data-color="f"', false)
        ->assertSee(__('meals.meals'), false)
        ->assertSee('M13 .5c0-.276-.226-.506-.498-.465', false)
        ->assertSeeInOrder([
            __('meals.tabs.wishlist'),
            __('meals.tabs.planned'),
        ])
        ->assertDontSee(__('meals.tabs.discarded'))
        ->assertDontSee('href="'.route('meals.index', ['status' => 'shortlist']).'"', false)
        ->assertDontSee(__('meals.tabs.shortlist'))
        ->assertSee('aria-current="page"', false)
        ->assertSee(__('meals.new_wish'))
        ->assertSee('placeholder="'.__('meals.prompt').'"', false)
        ->assertSee('action="'.route('meals.store').'"', false)
        ->assertSee(__('meals.more'))
        ->assertSee(__('meals.recipe_link'))
        ->assertSee(__('meals.comment'))
        ->assertDontSee('name="status"', false)
        ->assertDontSee('var(--color-', false)
        ->assertSee(__('meals.empty_by_status.wishlist'));
});

it('lists wishlist meals newest first as rows that open', function () {
    $owner = User::factory()->withFeatures(Feature::AddMealsToWishlist)->create(['name' => 'Ada']);
    $viewer = User::factory()->create();
    $createdAt = now()->timezone(config('app.timezone'))->setTime(15, 45);
    Meal::factory()->for($owner)->create([
        'name' => 'Pasta',
        'recipe_link' => 'https://example.com/pasta',
        'comment' => 'Med citron',
        'status' => MealStatus::Wishlist,
        'created_at' => $createdAt,
    ]);
    Meal::factory()->for($owner)->create([
        'name' => 'Soppa',
        'status' => MealStatus::Shortlist,
    ]);
    Meal::factory()->for($owner)->create([
        'name' => 'Tacos',
        'recipe_link' => null,
        'comment' => null,
        'status' => MealStatus::Wishlist,
        'created_at' => $createdAt->copy()->addMinute(),
    ]);

    $response = $this->actingAs($viewer)
        ->get(route('meals.index'))
        ->assertSuccessful()
        ->assertSee('x-data="{ open: false }"', false)
        ->assertSee('x-bind:aria-expanded="open.toString()"', false)
        ->assertSee('x-show="open"', false)
        ->assertSee('m19.5 8.25-7.5 7.5-7.5-7.5', false)
        ->assertSee('Pasta')
        ->assertSee('Tacos')
        ->assertSee('href="https://example.com/pasta"', false)
        ->assertSee('Med citron')
        ->assertSee(__('meals.no_details'))
        ->assertSee($createdAt->toDateString())
        ->assertSee('Ada')
        ->assertSee('Soppa')
        ->assertSeeInOrder([__('meals.tabs.shortlist'), 'Soppa', __('meals.tabs.wishlist'), 'Tacos', 'Pasta'])
        ->assertDontSee(__('meals.empty_by_status.wishlist'));

    expect($response->getContent())->toMatch('/Soppa.*Tacos.*Pasta/s');
});

it('shows the shortlist at the top of the wishlist tab and the other statuses on their own tabs', function () {
    $user = User::factory()->withFeatures(Feature::AddMealsToWishlist)->create();
    Meal::factory()->for($user)->create(['name' => 'Önskad', 'status' => MealStatus::Wishlist]);
    Meal::factory()->for($user)->create(['name' => 'Kortad', 'status' => MealStatus::Shortlist]);
    Meal::factory()->for($user)->create(['name' => 'Slängd soppa', 'status' => MealStatus::Discarded]);

    // Old links to the shortlist tab land on the wishlist tab, which shows the shortlist first.
    $wishlist = $this->actingAs($user)
        ->get(route('meals.index', ['status' => 'shortlist']))
        ->assertSuccessful()
        ->assertSeeInOrder(['Kortad', 'action="'.route('meals.store').'"', 'Önskad'], false)
        ->assertDontSee('Slängd soppa');

    expect($wishlist->getContent())
        ->toMatch('/href="'.preg_quote(route('meals.index', ['status' => 'wishlist']), '/').'"\\s+aria-current="page"/');

    $this->actingAs($user)
        ->get(route('meals.index'))
        ->assertSuccessful()
        ->assertSeeInOrder([__('meals.tabs.shortlist'), 'Kortad', __('meals.tabs.wishlist'), 'Önskad']);

    $this->actingAs($user)
        ->get(route('meals.index', ['status' => 'planned']))
        ->assertSuccessful()
        ->assertSee(__('meals.nothing_planned'))
        ->assertDontSee('Kortad');

    $this->actingAs($user)
        ->get(route('meals.index', ['status' => 'discarded']))
        ->assertSuccessful()
        ->assertSee('Slängd soppa')
        ->assertDontSee('Önskad')
        ->assertDontSee('action="'.route('meals.store').'"', false);

    $this->actingAs($user)
        ->get(route('meals.index', ['status' => 'cooked']))
        ->assertSuccessful()
        ->assertSee('Önskad')
        ->assertDontSee('Slängd soppa')
        ->assertSee('action="'.route('meals.store').'"', false);
});

it('saves a new meal on the wishlist', function () {
    $user = User::factory()->withFeatures(Feature::AddMealsToWishlist)->create();

    $this->actingAs($user)
        ->post(route('meals.store'), [
            'name' => ' Pasta ',
            'recipe_link' => ' https://example.com/pasta ',
            'comment' => ' Med citron ',
        ])
        ->assertRedirect(route('meals.index'))
        ->assertSessionHas('status', __('meals.created'));

    $meal = Meal::query()->sole();

    expect($meal->name)->toBe('Pasta')
        ->and($meal->recipe_link)->toBe('https://example.com/pasta')
        ->and($meal->comment)->toBe('Med citron')
        ->and($meal->status)->toBe(MealStatus::Wishlist)
        ->and($meal->user_id)->toBe($user->id)
        ->and($meal->context_id)->toBe($user->currentContextId());

    $this->actingAs($user)
        ->get(route('meals.index'))
        ->assertSuccessful()
        ->assertSee(__('meals.created'));
});

it('keeps a posted meal on the wishlist', function () {
    $user = User::factory()->withFeatures(Feature::AddMealsToWishlist)->create();

    $this->actingAs($user)
        ->post(route('meals.store'), [
            'name' => 'Soppa',
            'recipe_link' => '   ',
            'comment' => '   ',
            'status' => MealStatus::Shortlist->value,
        ])
        ->assertRedirect(route('meals.index'));

    $meal = Meal::query()->sole();

    expect($meal->recipe_link)->toBeNull()
        ->and($meal->comment)->toBeNull()
        ->and($meal->status)->toBe(MealStatus::Wishlist);
});

it('requires only a name', function () {
    $this->actingAs(User::factory()->withFeatures(Feature::AddMealsToWishlist)->create())
        ->post(route('meals.store'), [
            'name' => '   ',
            'recipe_link' => 'not a url',
            'comment' => '   ',
            'status' => 'cooked',
        ])
        ->assertSessionHasErrors(['name', 'recipe_link'])
        ->assertSessionDoesntHaveErrors(['comment', 'status']);

    expect(Meal::query()->count())->toBe(0);
});

it('keeps meals inside the household', function () {
    $user = User::factory()->create();
    $elsewhere = Context::query()->create(['name' => 'Annan']);

    Meal::factory()->for($user)->create([
        'name' => 'Hemmamat',
        'context_id' => $user->currentContextId(),
    ]);
    Meal::factory()->create([
        'name' => 'Grannens mat',
        'context_id' => $elsewhere->id,
    ]);

    $this->actingAs($user)
        ->get(route('meals.index'))
        ->assertSuccessful()
        ->assertSee('Hemmamat')
        ->assertDontSee('Grannens mat');
});

it('lets only those with the wishlist permission add a meal', function () {
    $member = User::factory()->create();
    $reader = User::factory()->withRole(Role::Reader)->create();
    $admin = User::factory()->withRole(Role::Admin)->create();

    foreach ([$member, $reader] as $user) {
        $this->actingAs($user)
            ->get(route('meals.index'))
            ->assertSuccessful()
            ->assertDontSee('action="'.route('meals.store').'"', false);

        $this->actingAs($user)
            ->post(route('meals.store'), ['name' => 'Pasta'])
            ->assertForbidden();
    }

    expect(Meal::query()->count())->toBe(0);

    $this->actingAs($admin)
        ->post(route('meals.store'), ['name' => 'Pasta'])
        ->assertRedirect(route('meals.index'));

    expect(Meal::query()->sole()->context_id)->toBe($admin->currentContextId());
});

it('moves a meal between the wishlist, the shortlist and discarded', function () {
    $user = User::factory()->withFeatures(Feature::AddMealsToShortlist)->create();
    $meal = Meal::factory()->for($user)->create(['name' => 'Lasagne', 'status' => MealStatus::Wishlist]);

    $steps = [
        [MealStatus::Wishlist, MealStatus::Shortlist],
        [MealStatus::Shortlist, MealStatus::Wishlist],
        [MealStatus::Wishlist, MealStatus::Discarded],
        [MealStatus::Discarded, MealStatus::Wishlist],
        [MealStatus::Wishlist, MealStatus::Shortlist],
        [MealStatus::Shortlist, MealStatus::Discarded],
    ];

    foreach ($steps as [$from, $to]) {
        expect($meal->fresh()->status)->toBe($from);

        $this->actingAs($user)
            ->patch(route('meals.status', $meal), ['status' => $to->value])
            ->assertRedirect(route('meals.index', ['status' => $from->tab()->value]))
            ->assertSessionHas('status', __('meals.moved.'.$to->value, ['name' => 'Lasagne']));

        expect($meal->fresh()->status)->toBe($to);
    }
});

it('refuses moves that are not allowed', function () {
    $user = User::factory()->withFeatures(Feature::AddMealsToShortlist)->create();
    $discarded = Meal::factory()->for($user)->create(['status' => MealStatus::Discarded]);
    $planned = Meal::factory()->for($user)->create(['status' => MealStatus::Planned]);
    $wish = Meal::factory()->for($user)->create(['status' => MealStatus::Wishlist]);

    $this->actingAs($user)
        ->patch(route('meals.status', $discarded), ['status' => MealStatus::Shortlist->value])
        ->assertSessionHasErrors(['status' => __('meals.move_refused')]);

    $this->actingAs($user)
        ->patch(route('meals.status', $planned), ['status' => MealStatus::Wishlist->value])
        ->assertSessionHasErrors(['status' => __('meals.move_refused')]);

    $this->actingAs($user)
        ->patch(route('meals.status', $wish), ['status' => MealStatus::Planned->value])
        ->assertSessionHasErrors(['status' => __('meals.move_refused')]);

    $this->actingAs($user)
        ->patch(route('meals.status', $wish), ['status' => 'cooked'])
        ->assertSessionHasErrors(['status']);

    expect($discarded->fresh()->status)->toBe(MealStatus::Discarded)
        ->and($planned->fresh()->status)->toBe(MealStatus::Planned)
        ->and($wish->fresh()->status)->toBe(MealStatus::Wishlist);
});

it('lets only those with the shortlist permission move meals in their household', function () {
    $member = User::factory()->create();
    $reader = User::factory()->withRole(Role::Reader)->create();
    $admin = User::factory()->withRole(Role::Admin)->create();
    $mover = User::factory()->withFeatures(Feature::AddMealsToShortlist)->create();
    $elsewhere = Context::query()->create(['name' => 'Annan']);
    $meal = Meal::factory()->create(['status' => MealStatus::Wishlist, 'context_id' => $admin->currentContextId()]);
    $foreign = Meal::factory()->create(['status' => MealStatus::Wishlist, 'context_id' => $elsewhere->id]);

    foreach ([$member, $reader] as $user) {
        $this->actingAs($user)
            ->patch(route('meals.status', $meal), ['status' => MealStatus::Shortlist->value])
            ->assertForbidden();
    }

    $this->actingAs($mover)
        ->patch(route('meals.status', $foreign), ['status' => MealStatus::Shortlist->value])
        ->assertForbidden();

    expect($meal->fresh()->status)->toBe(MealStatus::Wishlist)
        ->and($foreign->fresh()->status)->toBe(MealStatus::Wishlist);

    $this->actingAs($admin)
        ->patch(route('meals.status', $meal), ['status' => MealStatus::Shortlist->value])
        ->assertRedirect();

    expect($meal->fresh()->status)->toBe(MealStatus::Shortlist);
});

it('shows the move buttons only to those who may move meals', function () {
    $mover = User::factory()->withFeatures(Feature::AddMealsToShortlist)->create();
    $member = User::factory()->create();
    Meal::factory()->for($mover)->create(['name' => 'Önskad', 'status' => MealStatus::Wishlist]);
    Meal::factory()->for($mover)->create(['name' => 'Bortvald', 'status' => MealStatus::Discarded]);

    $this->actingAs($mover)
        ->get(route('meals.index'))
        ->assertSee(__('meals.move_to.shortlist'))
        ->assertSee(__('meals.move_to.discarded'))
        ->assertSee('name="status" value="shortlist"', false);

    $this->actingAs($mover)
        ->get(route('meals.index', ['status' => 'discarded']))
        ->assertSee(__('meals.restore'))
        ->assertDontSee(__('meals.move_to.shortlist'));

    $this->actingAs($member)
        ->get(route('meals.index'))
        ->assertSee('Önskad')
        ->assertDontSee(__('meals.move_to.shortlist'))
        ->assertDontSee('action="'.route('meals.status', Meal::query()->where('name', 'Önskad')->sole()).'"', false);
});

it('shows the Bortvalda tab only when the household has discarded meals', function () {
    $user = User::factory()->create();
    $elsewhere = Context::query()->create(['name' => 'Annan']);
    Meal::factory()->create(['status' => MealStatus::Discarded, 'context_id' => $elsewhere->id]);

    $this->actingAs($user)
        ->get(route('meals.index'))
        ->assertSuccessful()
        ->assertDontSee(__('meals.tabs.discarded'))
        ->assertDontSee('href="'.route('meals.index', ['status' => 'discarded']).'"', false);

    $this->actingAs($user)
        ->get(route('meals.index', ['status' => 'discarded']))
        ->assertRedirect(route('meals.index'));

    Meal::factory()->for($user)->create(['name' => 'Slängd soppa', 'status' => MealStatus::Discarded]);

    $this->actingAs($user)
        ->get(route('meals.index'))
        ->assertSuccessful()
        ->assertSeeInOrder([__('meals.tabs.wishlist'), __('meals.tabs.planned'), __('meals.tabs.discarded')]);
});

it('goes to the wishlist with the message when the last discarded meal is restored', function () {
    $user = User::factory()->withFeatures(Feature::AddMealsToShortlist)->create();
    $meal = Meal::factory()->for($user)->create(['name' => 'Lasagne', 'status' => MealStatus::Discarded]);

    $this->actingAs($user)
        ->followingRedirects()
        ->patch(route('meals.status', $meal), ['status' => MealStatus::Wishlist->value])
        ->assertSuccessful()
        ->assertSee(__('meals.moved.wishlist', ['name' => 'Lasagne']))
        ->assertDontSee(__('meals.tabs.discarded'));

    expect($meal->fresh()->status)->toBe(MealStatus::Wishlist);
});

it('shows the delete-all button on the Bortvalda tab to admins only', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $mover = User::factory()->withFeatures(Feature::AddMealsToShortlist)->create();
    Meal::factory()->for($admin)->create(['name' => 'Slängd soppa', 'status' => MealStatus::Discarded]);

    $this->actingAs($admin)
        ->get(route('meals.index', ['status' => 'discarded']))
        ->assertSuccessful()
        ->assertSee('action="'.route('meals.discarded.destroy').'"', false)
        ->assertSee(__('meals.delete_discarded'));

    $this->actingAs($admin)
        ->get(route('meals.index'))
        ->assertDontSee(__('meals.delete_discarded'));

    $this->actingAs($mover)
        ->get(route('meals.index', ['status' => 'discarded']))
        ->assertSee('Slängd soppa')
        ->assertDontSee(__('meals.delete_discarded'));

    $this->actingAs($mover)
        ->delete(route('meals.discarded.destroy'))
        ->assertForbidden();

    expect(Meal::query()->count())->toBe(1);
});

it('deletes every discarded meal in the household for good', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $first = Meal::factory()->for($admin)->create(['status' => MealStatus::Discarded]);
    Meal::factory()->for($admin)->create(['status' => MealStatus::Discarded]);
    $wish = Meal::factory()->for($admin)->create(['status' => MealStatus::Wishlist]);
    $shortlisted = Meal::factory()->for($admin)->create(['status' => MealStatus::Shortlist]);
    App\Models\MealRating::factory()->for($first)->create(['rating' => 2]);
    $elsewhere = Context::query()->create(['name' => 'Annan']);
    $foreign = Meal::factory()->create(['status' => MealStatus::Discarded, 'context_id' => $elsewhere->id]);

    $this->actingAs($admin)
        ->delete(route('meals.discarded.destroy'))
        ->assertRedirect(route('meals.index'))
        ->assertSessionHas('status', trans_choice('meals.discarded_deleted', 2, ['count' => 2]));

    expect(Meal::query()->where('status', MealStatus::Discarded)->pluck('id')->all())->toBe([$foreign->id])
        ->and($wish->fresh())->not->toBeNull()
        ->and($shortlisted->fresh())->not->toBeNull()
        ->and(App\Models\MealRating::query()->count())->toBe(0);

    // The tab is gone now that it's empty.
    $this->actingAs($admin)
        ->get(route('meals.index'))
        ->assertDontSee(__('meals.tabs.discarded'));
});
