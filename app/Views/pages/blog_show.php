<?php

declare(strict_types=1);

view_public('layouts.app', [
    'title' => $title ?? (string) ($post['title'] ?? 'Blog'),
    'bodyClass' => 'page-blog',
    'metaDescription' => $metaDescription ?? '',
    'post' => $post ?? [],
    'contentView' => __FILE__ . '.content',
]);
