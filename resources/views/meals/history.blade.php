@extends('layouts.app')

@section('title', __('meals.history_title'))
@section('back', route('meals.index', ['status' => 'planned']))

@section('content')
    @php($canWish = auth()->user()->can('create', App\Models\Meal::class))

    <div class="space-y-4">
        @if (auth()->user()->canWrite())
            <x-meals.edit-sheet :tags="$tags" />
        @endif

        @if ($meals->isEmpty())
            <p class="rounded-card border border-surface-line bg-surface px-4 py-3 text-[15px] text-muted">{{ __('meals.history_empty') }}</p>
        @else
            <x-ui.group>
                @foreach ($meals as $meal)
                    @include('meals.earlier-meal', ['meal' => $meal, 'canWish' => $canWish])
                @endforeach
            </x-ui.group>

            <div>{{ $meals->links() }}</div>
        @endif
    </div>
@endsection
