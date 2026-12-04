@props(['shortlist' => null, 'tags' => collect()])

{{-- The meal planner's sheets. A day opens "pick-meal" with the window event "plan-date"
     ({ date, heading }) and lists the shortlist; those who may (MealPolicy::createPlannedMeal) can also write a new
     meal straight onto the day at the bottom. A meal opens "pick-day" with "plan-meal" ({ id, name, date, tag })
     and asks for a day. Both sheets offer the household's tags (x-meals.tag-picker), sent as tag_id.
     After a failed save, the sheet that was used opens again. --}}
@php
    $failed = $errors->has('date') && old('form') === 'pick-day' ? (int) old('meal_id') : null;
    $retry = $failed
        ? ['id' => $failed, 'name' => (string) old('meal_name'), 'date' => (string) old('date'), 'tag' => old('tag_id') ? (int) old('tag_id') : null]
        : ['id' => null, 'name' => '', 'date' => today()->toDateString(), 'tag' => null];
    $planUrl = route('meals.plan', ['meal' => '__MEAL__']);
    $canCreatePlannedMeal = auth()->user()->can('createPlannedMeal', App\Models\Meal::class);
    $createPlannedMealFailed = $canCreatePlannedMeal && old('form') === 'create-planned-meal' && $errors->hasAny(['new_meal_name', 'date']);
@endphp

<div {{ $attributes }}>
    @if ($shortlist !== null)
        <x-ui.sheet
            name="pick-meal"
            :title="$canCreatePlannedMeal ? __('meals.pick_or_add_meal') : __('meals.pick_meal')"
            :close="__('layout.close')"
            :open="$createPlannedMealFailed"
            :autofocus="$shortlist->isEmpty()"
        >
            <div
                x-data="{ date: @js($createPlannedMealFailed ? (string) old('date') : ''), heading: @js($createPlannedMealFailed ? (string) old('day_heading') : ''), tag: @js($createPlannedMealFailed && old('tag_id') ? (int) old('tag_id') : null) }"
                x-on:plan-date.window="date = $event.detail.date; heading = $event.detail.heading; tag = null"
                class="space-y-3"
            >
                <p class="text-[14px] text-muted" x-text="heading">{{ $createPlannedMealFailed ? old('day_heading') : '' }}</p>

                <x-meals.tag-picker :tags="$tags" model="tag" />

                @if ($shortlist->isEmpty())
                    <p class="rounded-card border border-surface-line bg-surface px-4 py-3 text-[15px] text-muted">{{ $canCreatePlannedMeal ? __('meals.shortlist_empty_short') : __('meals.shortlist_empty') }}</p>
                    @unless ($canCreatePlannedMeal)
                        <a href="{{ route('meals.index') }}" class="inline-flex h-11 w-full items-center justify-center rounded-field bg-tonal px-4 text-[15px] font-semibold text-tonal-ink">{{ __('meals.to_shortlist') }}</a>
                    @endunless
                @else
                    <div class="divide-y divide-surface-line overflow-hidden rounded-card border border-surface-line bg-surface">
                        @foreach ($shortlist as $meal)
                            <form method="POST" action="{{ route('meals.plan', $meal) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="date" x-bind:value="date">
                                @if ($tags->isNotEmpty())
                                    <input type="hidden" name="tag_id" value="" x-bind:value="tag ?? ''">
                                @endif
                                <button type="submit" class="flex min-h-12 w-full items-center gap-3 px-4 py-2 text-left text-[15px] font-semibold text-ink">
                                    <span class="shrink-0 text-accent"><x-icon name="utensils" size="5" /></span>
                                    <span class="min-w-0 flex-1 break-words">{{ $meal->name }}</span>
                                    <x-icon name="plus" size="5" stroke="2" class="shrink-0 text-muted" />
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif

                @if ($canCreatePlannedMeal)
                    {{-- A new meal straight onto the day, without the wishlist and the shortlist. --}}
                    <form method="POST" action="{{ route('meals.create-planned-meal') }}" class="space-y-3 pt-2" data-create-planned-meal>
                        @csrf
                        <input type="hidden" name="form" value="create-planned-meal">
                        <input type="hidden" name="date" value="{{ $createPlannedMealFailed ? old('date') : '' }}" x-bind:value="date">
                        <input type="hidden" name="day_heading" value="{{ $createPlannedMealFailed ? old('day_heading') : '' }}" x-bind:value="heading">
                        @if ($tags->isNotEmpty())
                            <input type="hidden" name="tag_id" value="" x-bind:value="tag ?? ''">
                        @endif

                        @if ($createPlannedMealFailed)
                            @error('date')
                                <x-ui.message type="error" :dismissible="false">{{ $message }}</x-ui.message>
                            @enderror
                        @endif

                        <x-ui.field
                            :label="__('meals.new_meal')"
                            name="new_meal_name"
                            :value="$createPlannedMealFailed ? old('new_meal_name') : ''"
                            :placeholder="__('meals.new_meal_placeholder')"
                            :show-error="$createPlannedMealFailed"
                            required
                            maxlength="255"
                            autocomplete="off"
                        />

                        <x-ui.button type="submit" class="w-full">{{ __('meals.create_planned_meal') }}</x-ui.button>
                    </form>
                @endif
            </div>
        </x-ui.sheet>
    @endif

    <x-ui.sheet name="pick-day" :title="__('meals.pick_day')" :close="__('layout.close')" :open="$failed !== null">
        <form
            method="POST"
            action="{{ $failed ? route('meals.plan', $failed) : '' }}"
            x-data="{ meal: @js($retry), url: @js($planUrl) }"
            x-on:plan-meal.window="meal = $event.detail"
            x-bind:action="meal.id ? url.replace('__MEAL__', meal.id) : ''"
            class="space-y-3"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="form" value="pick-day">
            <input type="hidden" name="meal_id" value="{{ $retry['id'] }}" x-bind:value="meal.id">
            <input type="hidden" name="meal_name" value="{{ $retry['name'] }}" x-bind:value="meal.name">

            <p class="text-[15px] font-semibold" x-text="meal.name">{{ $retry['name'] }}</p>

            <x-ui.field :label="__('meals.date')" name="date" id="pick-day-date" type="date" x-model="meal.date" :min="today()->toDateString()" required :show-error="$failed !== null" data-autofocus />

            <x-meals.tag-picker :tags="$tags" model="meal.tag" />
            @if ($tags->isNotEmpty())
                <input type="hidden" name="tag_id" value="{{ $retry['tag'] }}" x-bind:value="meal.tag ?? ''">
            @endif

            <div class="flex gap-2 pt-1">
                <x-ui.button variant="tonal" class="flex-1" x-on:click="open = false">{{ __('meals.cancel') }}</x-ui.button>
                <x-ui.button type="submit" class="flex-2">{{ __('meals.save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.sheet>
</div>
