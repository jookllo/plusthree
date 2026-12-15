<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Holiday theme
    |--------------------------------------------------------------------------
    |
    | A restrained seasonal ribbon and footer note on the public site.
    |
    | Leave HOLIDAY_THEME unset (null) for the automatic window: active from
    | 1 December to 6 January inclusive, evaluated in Africa/Nairobi. Set
    | HOLIDAY_THEME=true to show it immediately, or HOLIDAY_THEME=false to
    | hide it at any time. The panel (/mdosi) is never affected.
    |
    */

    'enabled' => ($value = env('HOLIDAY_THEME')) === null || $value === ''
        ? null
        : filter_var($value, FILTER_VALIDATE_BOOLEAN),

    'greeting' => 'Season’s greetings from plusthree',

    'note' => 'Thank you for reading, sharing and applying through us this year. Wishing you a restful break and a bright start to the new year.',

    // Month-day (MM-DD) the automatic window runs, inclusive at both ends.
    // Because the window wraps over New Year, isActive() treats a start
    // after the end as spanning the year boundary.
    'starts' => '12-01',

    'ends' => '01-06',

];
