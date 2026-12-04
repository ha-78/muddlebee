<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Earlier planned meals
    |--------------------------------------------------------------------------
    |
    | How many days back the "Planerat tidigare" list on the planner goes.
    | Meals planned before that are on the full history page, linked under the list.
    |
    */

    'earlier_days' => max(1, (int) env('MEALS_EARLIER_DAYS', 7)),

];
