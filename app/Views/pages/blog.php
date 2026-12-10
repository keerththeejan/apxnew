<?php

declare(strict_types=1);

view_public('layouts.app', [
    'title' => $title ?? 'Travel Blog',
    'bodyClass' => 'page-blog page-blog-index',
    'metaDescription' => $metaDescription ?? '',
    'page' => $page ?? null,
    'posts' => $posts ?? [],
    'contentView' => __FILE__ . '.content',
]);
