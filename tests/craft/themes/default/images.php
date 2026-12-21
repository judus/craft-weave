<?php

declare(strict_types=1);

return [
    'sample' => [
        'formats' => ['webp', 'jpg'],
        'transform' => ['width' => 120, 'height' => 90, 'densities' => [1, 2]],
        'sources' => [
            '(min-width: 960px)' => ['width' => 320],
            '(min-width: 600px)' => ['height' => 100, 'densities' => [1, 2]],
        ],
    ],
    'small' => ['transform' => ['width' => 90]],
    'auto' => [
        'transform' => ['height' => 60, 'densities' => [1, 1.5, 2]],
        'sources' => ['(orientation: portrait)' => ['width' => 72]],
    ],
];
