<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Page;

class PublicPageController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::query()->where('slug', $slug)->where('status', 'published')->where('visibility', 'public')->with('publishedRevision')->firstOrFail();
        abort_unless($page->publishedRevision, 404);
        return response()->json(['data' => ['title' => $page->publishedRevision->title, 'description' => $page->publishedRevision->description, 'slug' => $page->slug, 'template' => $page->template, 'published_at' => $page->published_at, 'sections' => collect($page->publishedRevision->sections)->where('enabled', true)->values()->all()]]);
    }
}
