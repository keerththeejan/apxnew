<?php

declare(strict_types=1);

view('layouts.admin', [
    'title' => $title ?? 'APX Admin - Service Bookings',
    'pageKey' => $pageKey ?? 'bookings',
    'pageTitle' => $pageTitle ?? 'Service Bookings',
    'crumb' => $crumb ?? 'APX / Service Bookings',
    'contentView' => __FILE__ . '.content',
    'q' => $q ?? '',
    'type' => $type ?? 'all',
    'status' => $status ?? 'all',
    'bookings' => $bookings ?? [],
    'total' => $total ?? 0,
    'totalAll' => $totalAll ?? 0,
    'page' => $page ?? 1,
    'pageCount' => $pageCount ?? 1,
    'flashSuccess' => $flashSuccess ?? null,
    'flashError' => $flashError ?? null,
]);
