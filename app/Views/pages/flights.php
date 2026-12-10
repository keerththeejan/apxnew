<?php

declare(strict_types=1);

view_public('layouts.app', [
    'title' => $title ?? 'Flights',
    'bodyClass' => 'page-flights',
    'metaDescription' => $metaDescription ?? '',
    'page' => $page ?? null,
    'deals' => $deals ?? [],
    'financeServices' => $financeServices ?? [],
    'destinations' => $destinations ?? [],
    'contentView' => __FILE__ . '.content',
]);
