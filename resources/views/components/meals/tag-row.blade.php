@props(['tag'])

{{-- One tag on the "Taggar" page, with how many planned meals have it, a pencil and a trash can. --}}
<div {{ $attributes->class('flex min-h-13 items-center gap-1 py-1.5 pr-1.5 pl-4') }}>
    <div class="min-w-0 flex-1 py-1">
        <p class="truncate text-[15px] font-semibold text-ink">{{ $tag->name }}</p>
        <p class="truncate text-[13px] text-muted">{{ trans_choice('meals.tags.meals_count', $tag->meals_count, ['count' => $tag->meals_count]) }}</p>
    </div>

    @can('update', $tag)
        <x-lists.edit-button event="edit-tag" :editor="$tag->toEditor()" :label="__('meals.tags.change', ['name' => $tag->name])" />
    @endcan

    @can('delete', $tag)
        <form method="POST" action="{{ route('meals.tags.destroy', $tag) }}" onsubmit="return confirm(@js(__('meals.tags.confirm_delete')))">
            @csrf
            @method('DELETE')

            <x-ui.button type="submit" variant="ghost" icon :aria-label="__('meals.tags.delete', ['name' => $tag->name])">
                <span class="text-muted"><x-icon name="trash" size="5" /></span>
            </x-ui.button>
        </form>
    @endcan
</div>
