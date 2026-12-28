<?php

use Illuminate\Support\Facades\Route;

Route::get('robots.txt', function () {
    $content = null;
    try {
        $content = settings()->group('robots_txt')->get('robots_txt');
    } catch (\Throwable $e) {
        $content = null;
    }

    if (!is_string($content) || trim($content) === '') {
        $staticPath = public_path('robots.txt');
        $content = is_file($staticPath) ? (string) file_get_contents($staticPath) : "User-agent: *\nAllow: /\n";
    }

    return response($content, 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
});
