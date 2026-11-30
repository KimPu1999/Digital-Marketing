<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminPageRequest;
use App\Models\AuditLog;
use App\Models\Page;
use App\Models\PageRevision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPageController extends Controller
{
    private const RESERVED_SLUGS = ['admin', 'api', 'login', 'register', 'dashboard', 'account', 'forgot-password', 'reset-password', 'verify-email', 'services', 'portfolio', 'pricing', 'blog', 'contact', 'about', 'faq', 'get-a-quote', 'team', 'terms', 'privacy-policy', 'thank-you', 'robots.txt', 'sitemap.xml'];

    public function index(Request $request)
    {
        $query = Page::with('author')->withCount('revisions')->latest();
        if ($request->filled('search')) $query->where(fn ($builder) => $builder->where('title', 'like', '%'.$request->string('search')->toString().'%')->orWhere('slug', 'like', '%'.$request->string('search')->toString().'%'));
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        return $query->paginate(min(max((int) $request->query('per_page', 20), 1), 100));
    }

    public function store(AdminPageRequest $request)
    {
        $this->guardSlug($request->string('slug')->toString());
        $page = DB::transaction(function () use ($request): Page {
            $data = $request->validated();
            $sections = $data['sections'];
            unset($data['sections'], $data['change_summary']);
            $data += ['status' => 'draft', 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id, 'author_id' => $request->user()->id];
            $page = Page::create($data);
            $this->replaceSections($page, $sections);
            $this->createRevision($page, $request, 'draft', $request->input('change_summary', 'Page created.'));
            return $page->load('sections');
        });
        $this->audit($request, 'page.created', $page);
        return response()->json(['data' => $page, 'message' => 'Page draft created.'], 201);
    }

    public function show(Page $page)
    {
        return response()->json(['data' => $page->load(['sections', 'revisions.editor', 'author'])]);
    }

    public function update(AdminPageRequest $request, Page $page)
    {
        $this->guardSlug($request->string('slug')->toString(), $page);
        $updated = DB::transaction(function () use ($request, $page): Page {
            $data = $request->validated();
            $sections = $data['sections'];
            unset($data['sections'], $data['change_summary']);
            $page->update($data + ['updated_by' => $request->user()->id]);
            $this->replaceSections($page, $sections);
            $this->createRevision($page, $request, 'draft', $request->input('change_summary', 'Draft updated.'));
            return $page->fresh()->load('sections');
        });
        $this->audit($request, 'page.updated', $updated);
        return response()->json(['data' => $updated, 'message' => 'Draft saved.']);
    }

    public function publish(Request $request, Page $page)
    {
        abort_if($page->visibility !== 'public', 422, 'Private pages cannot be published publicly.');
        $published = DB::transaction(function () use ($request, $page): Page {
            $page->load('sections');
            abort_if($page->sections->isEmpty(), 422, 'Add at least one section before publishing.');
            $revision = $this->createRevision($page, $request, 'published', 'Published from current draft.');
            $page->update(['status' => 'published', 'published_revision_id' => $revision->id, 'published_at' => now(), 'updated_by' => $request->user()->id]);
            return $page->fresh()->load('sections', 'publishedRevision');
        });
        $this->audit($request, 'page.published', $published);
        return response()->json(['data' => $published, 'message' => 'Page published.']);
    }

    public function unpublish(Request $request, Page $page)
    {
        $page->update(['status' => 'draft', 'updated_by' => $request->user()->id]);
        $this->audit($request, 'page.unpublished', $page);
        return response()->json(['data' => $page->fresh(), 'message' => 'Page unpublished.']);
    }

    public function revisions(Page $page)
    {
        return response()->json(['data' => $page->revisions()->with('editor:id,name,email')->paginate(20)]);
    }

    public function restoreRevision(Request $request, Page $page, PageRevision $revision)
    {
        abort_unless($revision->page_id === $page->id, 404);
        DB::transaction(function () use ($request, $page, $revision): void {
            $page->update(['title' => $revision->title, 'description' => $revision->description, 'status' => 'draft', 'updated_by' => $request->user()->id]);
            $this->replaceSections($page, $revision->sections);
            $this->createRevision($page, $request, 'draft', "Restored revision {$revision->revision_number} as a new draft.");
        });
        $this->audit($request, 'page.revision_restored', $page);
        return response()->json(['data' => $page->fresh()->load('sections'), 'message' => 'Revision restored as a new draft.']);
    }

    private function replaceSections(Page $page, array $sections): void
    {
        $page->sections()->delete();
        foreach (array_values($sections) as $order => $section) {
            $page->sections()->create(['type' => $section['type'], 'configuration' => $this->safeConfiguration($section['configuration']), 'sort_order' => $section['sort_order'] ?? $order, 'enabled' => $section['enabled'] ?? true, 'schema_version' => 1]);
        }
    }

    private function safeConfiguration(array $configuration): array
    {
        $allowed = ['eyebrow', 'title', 'subtitle', 'description', 'body', 'image_url', 'alt', 'href', 'cta_label', 'secondary_cta_label', 'secondary_cta_href', 'alignment', 'background', 'items', 'service_slugs', 'project_slugs', 'post_slugs', 'limit', 'anchor', 'height'];
        return collect($configuration)->only($allowed)->all();
    }

    private function createRevision(Page $page, Request $request, string $status, string $summary): PageRevision
    {
        $page->load('sections');
        $revision = PageRevision::create(['page_id' => $page->id, 'revision_number' => ((int) $page->revisions()->max('revision_number')) + 1, 'status' => $status, 'title' => $page->title, 'description' => $page->description, 'sections' => $page->sections->map(fn ($section) => ['type' => $section->type, 'configuration' => $section->configuration, 'sort_order' => $section->sort_order, 'enabled' => $section->enabled, 'schema_version' => $section->schema_version])->values()->all(), 'change_summary' => $summary, 'created_by' => $request->user()->id, 'published_at' => $status === 'published' ? now() : null]);
        if ($status === 'published') PageRevision::where('page_id', $page->id)->where('id', '!=', $revision->id)->where('status', 'published')->update(['status' => 'archived']);
        return $revision;
    }

    private function guardSlug(string $slug, ?Page $page = null): void
    {
        abort_if(in_array($slug, self::RESERVED_SLUGS, true), 422, 'This slug is reserved by the application.');
        if ($page && $page->slug === $slug) return;
    }

    private function audit(Request $request, string $action, Page $page): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'auditable_type' => Page::class, 'auditable_id' => $page->id, 'action' => $action, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
