{{-- A meal planned on an earlier day, on the planner and on the history page: its day, "Ändra" (author or admin)
     and "Önska igen" for those who may wish. --}}
<x-meal :meal="$meal">
    <x-slot:meta>{{ $meal->calendarDate->heading }}</x-slot:meta>
    @if ($canWish || auth()->user()->can('update', $meal))
        <x-slot:actions>
            @can('update', $meal)
                <x-meals.edit-button :meal="$meal" />
            @endcan
            @if ($canWish)
                <form method="POST" action="{{ route('meals.again', $meal) }}">
                    @csrf
                    <x-ui.button type="submit" variant="tonal">{{ __('meals.wish_again') }}</x-ui.button>
                </form>
            @endif
        </x-slot:actions>
    @endif
</x-meal>
