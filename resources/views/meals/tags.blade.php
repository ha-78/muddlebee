@extends('layouts.app')

@section('title', __('meals.tags.title'))

@section('content')
    <div class="space-y-6">
        <x-meals.edit-tag-sheet />

        <x-ui.quick-add
            :label="__('meals.tags.new')"
            :placeholder="__('meals.tags.placeholder')"
            name="tag_name"
            :action="route('meals.tags.store')"
            :value="old('form') === 'edit-tag' ? '' : old('tag_name')"
            required
            maxlength="50"
        />

        @if ($tags->isEmpty())
            <p class="rounded-card border border-surface-line bg-surface px-4 py-3 text-[15px] text-muted">{{ __('meals.tags.empty') }}</p>
        @else
            <x-ui.group :heading="__('meals.tags.title')">
                @foreach ($tags as $tag)
                    <x-meals.tag-row :tag="$tag" />
                @endforeach
            </x-ui.group>
        @endif

        <p class="px-1 text-[13px] text-muted">{{ __('meals.tags.hint') }}</p>
    </div>
@endsection
