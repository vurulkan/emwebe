<?php

$sections = [
    'Contact' => env('INSTITUTION_CONTACT'),
    'Privacy' => env('INSTITUTION_PRIVACY'),
    'Accessibility' => env('INSTITUTION_ACCESSIBILITY'),
    'Content removal' => env('INSTITUTION_REMOVAL'),
    'Erasmus+ visibility' => env('INSTITUTION_VISIBILITY'),
];

return [
    'sections' => env('INSTITUTION_APPROVED', false) === true
        ? array_filter($sections, fn (mixed $text): bool => is_string($text) && trim($text) !== '')
        : [],
];
