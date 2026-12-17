<?php

use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

Route::get('/news', function () {
    $posts = Post::published()->latest('published_at')->paginate(20, ['title', 'slug', 'excerpt']);

    return Inertia::render('cms/News', ['posts' => $posts]);
})->name('cms.news');

Route::get('/news/{slug}', function (string $slug) {
    $post = Post::published()->where('slug', $slug)->firstOrFail();

    return Inertia::render('cms/Article', [
        'title' => $post->title,
        'body' => Str::sanitizeHtml($post->body),
        'cover' => $post->cover ? Storage::disk('public')->url($post->cover) : null,
    ]);
})->name('cms.post');

Route::get('/{slug}', function (string $slug) {
    $page = Page::published()->where('slug', $slug)->firstOrFail();

    return Inertia::render('cms/Article', [
        'title' => $page->title,
        'body' => Str::sanitizeHtml($page->body),
        'cover' => null,
    ]);
})->where('slug', '[a-zA-Z0-9_-]+')->fallback()->name('cms.page');
