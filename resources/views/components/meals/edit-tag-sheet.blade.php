{{-- The "Ändra tagg" sheet, one per page. A tag's pencil sends MealTag::toEditor() with the window event
     "edit-tag" and opens the sheet. After a failed save it opens again with what was typed. --}}
@php
    $failed = $errors->has('tag_edit_name') && old('form') === 'edit-tag';
    $saved = $failed ? App\Models\MealTag::query()->find(old('tag_edit_id')) : null;
    $tag = $saved !== null
        ? array_merge($saved->toEditor(), ['name' => (string) old('tag_edit_name')])
        : ['id' => null, 'action' => '', 'name' => ''];
    $failed = $failed && $saved !== null;
@endphp

<x-ui.sheet name="edit-tag" :title="__('meals.tags.edit')" :close="__('layout.close')" :open="$failed">
    <form
        method="POST"
        action="{{ $tag['action'] }}"
        x-data="{ tag: @js($tag) }"
        x-on:edit-tag.window="tag = $event.detail"
        x-bind:action="tag.action"
        class="space-y-3"
    >
        @csrf
        @method('PATCH')
        <input type="hidden" name="form" value="edit-tag">
        <input type="hidden" name="tag_edit_id" value="{{ $tag['id'] }}" x-bind:value="tag.id">

        <x-ui.field :label="__('meals.tags.name')" name="tag_edit_name" x-model="tag.name" required maxlength="50" :show-error="$failed" data-autofocus />

        <div class="flex gap-2 pt-1">
            <x-ui.button variant="tonal" class="flex-1" x-on:click="open = false">{{ __('meals.cancel') }}</x-ui.button>
            <x-ui.button type="submit" class="flex-2">{{ __('meals.save') }}</x-ui.button>
        </div>
    </form>
</x-ui.sheet>
