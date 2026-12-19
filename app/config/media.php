<?php

return [
    'scanner' => env('MEDIA_SCANNER', 'clamdscan'),
    'quota_mb' => (int) env('MEDIA_SCHOOL_MB', 512),
    'max_kb' => (int) env('MEDIA_MAX_KB', 51200),
    'ffmpeg' => env('MEDIA_FFMPEG', false),
];
