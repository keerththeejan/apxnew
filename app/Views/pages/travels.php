<?php

declare(strict_types=1);

view_public('layouts.app', [
    'title' => $title ?? 'Travels & Parcel',
    'metaDescription' => $metaDescription ?? '',
    'page' => $page ?? [],
    'bodyClass' => 'page-travels',
    'contentView' => __FILE__ . '.content',
]);
