<?php

use App\Models\User;

it('marks Saturdays and Sundays on the start page', function (string $now, int $weekendDays) {
    $this->travelTo($now);

    $content = $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee('var(--color-', false)
        ->getContent();

    expect(substr_count($content, 'data-weekend'))->toBe($weekendDays)
        ->and(substr_count($content, 'ring-2 ring-inset ring-accent'))->toBe($weekendDays)
        // The sparkles add no data-color of their own, so the page's color counts don't change with the weekday.
        ->and(substr_count($content, 'data-color="d"'))->toBe(1);
})->with([
    // Monday: the small boxes hold Saturday the 12th and Sunday the 13th.
    'from a Monday' => ['2026-12-07 10:00:00', 2],
    // Friday: tomorrow (a big box) is Saturday, then Sunday, and the next weekend in the small boxes.
    'from a Friday' => ['2026-12-11 10:00:00', 4],
]);
