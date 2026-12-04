@extends('layouts.app')

@can('viewAny', App\Models\MealTag::class)
    @section('actions')
        <a href="{{ route('meals.tags.index') }}" class="inline-flex h-11 items-center rounded-field bg-tonal px-4 text-[15px] font-semibold text-tonal-ink">{{ __('meals.tags.manage') }}</a>
    @endsection
@endcan

@section('content')
    <div class="space-y-4">
        @error('meal')
            <x-ui.message type="error">{{ $message }}</x-ui.message>
        @enderror

        <x-ui.segmented
            :label="__('meals.meals')"
            :options="collect($tabs)->map(fn ($tab) => [
                'label' => $tab->tabLabel(),
                'href' => route('meals.index', ['status' => $tab->value]),
                'selected' => $tab === $status,
            ])->all()"
        />

        @if (auth()->user()->canWrite())
            <x-meals.edit-sheet :tags="$tags" />
        @endif

        @if ($status === App\Enums\MealStatus::Wishlist && $shortlist->isNotEmpty())
            @can('plan', App\Models\Meal::class)
                <x-meals.plan-sheets :tags="$tags" />
            @endcan

            {{-- The shortlist has no tab of its own: it sits at the top of the wishlist tab. --}}
            <x-ui.group :heading="__('meals.tabs.shortlist')">
                @foreach ($shortlist as $meal)
                    @include('meals.row', ['meal' => $meal, 'rated' => false])
                @endforeach
            </x-ui.group>
        @endif

        @if ($status === App\Enums\MealStatus::Wishlist)
            @can('create', App\Models\Meal::class)
                <x-ui.quick-add
                    :label="__('meals.new_wish')"
                    :placeholder="__('meals.prompt')"
                    name="name"
                    :action="route('meals.store')"
                    :value="old('form') === 'edit-meal' ? '' : old('name')"
                    :show-error="old('form') !== 'edit-meal'"
                    required
                    maxlength="255"
                    expandable
                    :more-label="__('meals.more')"
                    :expanded="old('form') !== 'edit-meal' && ($errors->hasAny(['recipe_link', 'comment']) || filled(old('recipe_link')) || filled(old('comment')))"
                >
                    <x-ui.field :label="__('meals.recipe_link')" name="recipe_link" type="url" :value="old('form') === 'edit-meal' ? '' : old('recipe_link')" maxlength="2048" placeholder="https://" :show-error="old('form') !== 'edit-meal'" />
                    <x-ui.field :label="__('meals.comment')" name="comment" multiline maxlength="10000" :show-error="old('form') !== 'edit-meal'">{{ old('form') === 'edit-meal' ? '' : old('comment') }}</x-ui.field>
                </x-ui.quick-add>
            @endcan
        @endif

        @if ($status === App\Enums\MealStatus::Planned)
            @include('meals.planner')
        @elseif ($meals->isEmpty())
            <p class="rounded-card border border-surface-line bg-surface px-4 py-3 text-[15px] text-muted">{{ $status->emptyMessage() }}</p>
        @else
            @if ($status === App\Enums\MealStatus::Wishlist)
                {{-- Nyast / Högst betyg / Flest betyg (MealService::sorts()), then a button that turns the order around.
                     The links only carry dir when it isn't the default (descending). --}}
                @php($ascending = $direction === App\Services\MealService::DIR_ASC)
                <div class="flex items-center justify-end gap-1 text-[13px]" role="group" aria-label="{{ __('meals.sort') }}">
                    @foreach (App\Services\MealService::sorts() as $value)
                        <a
                            href="{{ route('meals.index', ['status' => 'wishlist', 'sort' => $value, ...($ascending ? ['dir' => 'asc'] : [])]) }}"
                            @if ($sort === $value) aria-current="true" @endif
                            @class([
                                'inline-flex h-8 items-center rounded-full px-3',
                                'bg-tonal font-semibold text-tonal-ink' => $sort === $value,
                                'font-medium text-muted' => $sort !== $value,
                            ])
                        >{{ __('meals.sort_'.$value) }}</a>
                    @endforeach

                    <a
                        href="{{ route('meals.index', ['status' => 'wishlist', 'sort' => $sort, ...($ascending ? [] : ['dir' => 'asc'])]) }}"
                        aria-label="{{ $ascending ? __('meals.sort_ascending') : __('meals.sort_descending') }}"
                        title="{{ $ascending ? __('meals.sort_ascending') : __('meals.sort_descending') }}"
                        data-sort-direction="{{ $direction }}"
                        class="ml-1 grid size-8 place-items-center rounded-full bg-tonal text-tonal-ink"
                    >
                        <x-icon :name="$ascending ? 'bars-arrow-up' : 'bars-arrow-down'" size="4.5" stroke="2" />
                    </a>
                </div>
            @endif

            <x-ui.group :heading="$status === App\Enums\MealStatus::Wishlist && $shortlist->isNotEmpty() ? __('meals.tabs.wishlist') : null">
                @foreach ($meals as $meal)
                    @if ($status === App\Enums\MealStatus::Wishlist)
                        <x-meals.rating-scope :meal="$meal">
                            @include('meals.row', ['meal' => $meal, 'rated' => true])
                        </x-meals.rating-scope>
                    @else
                        @include('meals.row', ['meal' => $meal, 'rated' => false])
                    @endif
                @endforeach
            </x-ui.group>

            {{-- Admins can empty the Bortvalda tab for good. --}}
            @if ($status === App\Enums\MealStatus::Discarded)
                @can('deleteDiscarded', App\Models\Meal::class)
                    <form method="POST" action="{{ route('meals.discarded.destroy') }}" onsubmit="return confirm(@js(trans_choice('meals.confirm_delete_discarded', $meals->count(), ['count' => $meals->count()])))">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger" class="w-full">
                            <x-icon name="trash" size="5" />
                            {{ __('meals.delete_discarded') }}
                        </x-ui.button>
                    </form>
                @endcan
            @endif
        @endif
    </div>
@endsection
