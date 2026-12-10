<?php

declare(strict_types=1);

view_public('layouts.app', [
    'title' => $title ?? 'Insurance',
    'bodyClass' => 'page-insurance',
    'metaDescription' => $metaDescription ?? '',
    'page' => $page ?? null,
    'packages' => $packages ?? [],
    'destinations' => $destinations ?? [],
    'contentView' => __FILE__ . '.content',
]);
