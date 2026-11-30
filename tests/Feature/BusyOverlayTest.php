<?php

use App\Models\User;

it('puts the busy overlay, hidden, on signed-in pages and on the login page', function () {
    $pages = [
        fn () => $this->actingAs(User::factory()->create())->get(route('home')),
        fn () => $this->get(route('login')),
    ];

    foreach ($pages as $index => $page) {
        if ($index === 1) {
            auth()->logout();
        }

        $content = $page()
            ->assertSuccessful()
            ->assertSee('data-text="'.__('layout.saving').'"', false)
            ->assertDontSee('var(--color-', false)
            ->getContent();

        expect($content)
            ->toMatch('/<div\s+data-busy-overlay\s+hidden/')
            ->toMatch('/<span role="status" class="sr-only" data-busy-status/');
    }
});
