<?php

return [
    'policy_version' => env('ARTIST_POLICY_VERSION', '2026-11-v1'),

    'policy_effective_date' => 'November 26, 2026',

    'reapplication_cooldown_days' => (int) env('ARTIST_REAPPLICATION_COOLDOWN_DAYS', 7),

    'bio_min_length' => 15,
    'bio_max_length' => 1000,

    'artistic_styles' => [
        'Minimalist',
        'Abstract',
        'Contemporary',
        'Surrealism',
        'Geometric',
        'Vintage',
        'Pop Art',
        'Typography',
        'Illustration',
        'Photography',
        'Other',
    ],

    'social_platforms' => [
        'Instagram',
        'Behance',
        'Dribbble',
        'ArtStation',
        'Pinterest',
        'Personal Website',
        'Facebook',
        'Other',
    ],
];
