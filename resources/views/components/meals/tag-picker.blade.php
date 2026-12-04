@props(['tags', 'model'])

{{-- Optional tag for a meal being planned: "Ingen" plus one chip per tag. $model is the Alpine expression that
     holds the picked tag id (null for none); the sheet's form sends it as tag_id. Nothing when the household has
     no tags. --}}
@if ($tags->isNotEmpty())
    <div {{ $attributes->class('space-y-1') }}>
        <p class="text-[13px] font-medium text-muted">{{ __('meals.tags.label') }}</p>
        <div role="group" aria-label="{{ __('meals.tags.label') }}" class="flex flex-wrap gap-1.5">
            <x-ui.chip :when="'! '.$model" x-on:click="{{ $model }} = null">{{ __('meals.tags.none') }}</x-ui.chip>
            @foreach ($tags as $tag)
                <x-ui.chip :when="$model.' === '.$tag->id" x-on:click="{{ $model }} = {{ $tag->id }}">{{ $tag->name }}</x-ui.chip>
            @endforeach
        </div>
    </div>
@endif
