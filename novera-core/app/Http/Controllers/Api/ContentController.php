<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Api\Domain\ProblemDetails;
use App\Content\Actions\EntryManager;
use App\Content\Models\Entry;
use App\Content\Models\PostType;
use App\Core\Actions\AuditLogger;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ContentController extends Controller
{
    public function __construct(
        private readonly EntryManager $entryManager,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $postTypeSlug = $request->query('post_type', 'post');

        $postType = PostType::where('slug', $postTypeSlug)->first();

        if (! $postType) {
            return ProblemDetails::response(
                code: 'content.post_type_not_found',
                title: 'Post Type not found',
                status: 404,
                detail: "Post type [{$postTypeSlug}] does not exist.",
            );
        }

        $query = Entry::where('post_type_id', $postType->id)
            ->where('status', 'published')
            ->with('translations');

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $page = max((int) $request->query('page', 1), 1);

        $entries = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $entries->items(),
            'meta' => [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    public function show(Request $request, Entry $entry): Response
    {
        $entry->load('translations', 'postType');

        return response()->json([
            'data' => $entry,
        ]);
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'post_type_slug' => ['required', 'string', 'exists:post_types,slug'],
            'locale' => ['required', 'string', 'size:2'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255'],
            'content_html' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:draft,scheduled,published,archived'],
        ]);

        $postType = PostType::where('slug', $validated['post_type_slug'])->firstOrFail();

        $entry = $this->entryManager->create(
            postType: $postType,
            locale: $validated['locale'],
            title: $validated['title'],
            slug: $validated['slug'],
            contentHtml: $validated['content_html'] ?? null,
            status: $validated['status'] ?? 'draft',
            authorId: $request->user()->id,
        );

        $translation = $entry->translation($validated['locale']);

        $this->audit->record(
            action: 'content.entry.created',
            entityType: 'entry',
            entityId: (string) $entry->id,
            after: [
                'title' => $translation !== null ? $translation->title : $validated['title'],
                'slug' => $translation !== null ? $translation->slug : $validated['slug'],
                'status' => $entry->status,
            ],
            actorType: 'user',
            actorId: (string) $request->user()->id,
        );

        return response()->json([
            'data' => $entry->load('translations'),
        ], 201);
    }

    public function update(Request $request, Entry $entry): Response
    {
        $validated = $request->validate([
            'locale' => ['sometimes', 'string', 'size:2'],
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255'],
            'content_html' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:draft,scheduled,published,archived'],
        ]);

        $locale = $validated['locale'] ?? 'fa';
        $existing = $entry->translation($locale);
        $before = [
            'title' => $existing?->title,
            'slug' => $existing?->slug,
            'status' => $entry->status,
        ];

        if (isset($validated['title']) || isset($validated['slug']) || array_key_exists('content_html', $validated)) {
            $this->entryManager->saveTranslation(
                entry: $entry,
                locale: $locale,
                title: $validated['title'] ?? ($existing !== null ? $existing->title : ''),
                slug: $validated['slug'] ?? ($existing !== null ? $existing->slug : ''),
                contentHtml: $validated['content_html'] ?? $existing?->content_html,
                excerpt: $existing?->excerpt,
                authorId: (int) $request->user()->id,
            );
        }

        if (isset($validated['status'])) {
            $entry->status = $validated['status'];
            if ($validated['status'] === 'published') {
                $entry->published_at = now();
            }
            $entry->save();
        }

        $updated = $entry->translation($locale);

        $this->audit->record(
            action: 'content.entry.updated',
            entityType: 'entry',
            entityId: (string) $entry->id,
            before: $before,
            after: [
                'title' => $updated?->title,
                'slug' => $updated?->slug,
                'status' => $entry->status,
            ],
            actorType: 'user',
            actorId: (string) $request->user()->id,
        );

        return response()->json([
            'data' => $entry->load('translations'),
        ]);
    }

    public function destroy(Request $request, Entry $entry): Response
    {
        $entryId = $entry->id;
        $fa = $entry->translation('fa');
        $en = $entry->translation('en');
        $entryTitle = $fa !== null ? $fa->title : ($en !== null ? $en->title : "#{$entryId}");

        $entry->delete();

        $this->audit->record(
            action: 'content.entry.deleted',
            entityType: 'entry',
            entityId: (string) $entryId,
            before: ['title' => $entryTitle],
            actorType: 'user',
            actorId: (string) $request->user()->id,
        );

        return response()->json(['message' => 'محتوا حذف شد.']);
    }
}
