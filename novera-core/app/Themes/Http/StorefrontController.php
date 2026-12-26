<?php

declare(strict_types=1);

namespace App\Themes\Http;

use App\Content\Models\Entry;
use App\Content\Models\EntryTranslation;
use App\Content\Models\PostType;
use App\Content\Models\Taxonomy;
use App\Http\Controllers\Controller;
use App\Localization\Domain\LocaleManager;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\SlotHydrator;
use App\PageBuilder\Models\BuilderDocument;
use App\SeoSearch\Actions\RedirectManager;
use App\SeoSearch\Contracts\SearchProviderInterface;
use App\Themes\Actions\ThemeManager;
use App\Themes\ViewModels\PageViewModel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StorefrontController extends Controller
{
    public function __construct(
        private readonly LocaleManager $locales,
        private readonly DocumentService $documents,
        private readonly RedirectManager $redirects,
        private readonly SlotHydrator $hydrator,
        private readonly SearchProviderInterface $search,
        private readonly ?ThemeManager $themes = null,
    ) {}

    public function show(Request $request, ?string $slug = null): View|RedirectResponse
    {
        $redirect = $this->redirects->resolve($request->getPathInfo());
        if ($redirect !== null) {
            return redirect()->to($redirect->target_path, $redirect->status_code);
        }

        $locale = $this->locales->current();
        $targetSlug = ($slug === null || $slug === '') ? 'home' : trim($slug, '/');

        $document = BuilderDocument::query()
            ->where('slug', $targetSlug)
            ->where('locale', $locale->code)
            ->where('status', 'published')
            ->first();

        if ($document === null && $locale->code !== 'fa') {
            $document = BuilderDocument::query()
                ->where('slug', $targetSlug)
                ->where('locale', 'fa')
                ->where('status', 'published')
                ->first();
        }

        if ($document === null) {
            abort(404);
        }

        $compiled = $this->documents->getPublished($document);
        $rawHtml = $compiled !== null ? $compiled->compiled_html : '';
        /** @var array<string, array<string, mixed>> $dynamicSlots */
        $dynamicSlots = $compiled !== null && is_array($compiled->dynamic_slots_json) ? $compiled->dynamic_slots_json : [];
        $hydratedHtml = $this->hydrator->hydrate($rawHtml, [
            'document' => $document,
            'locale' => $locale->code,
        ], $dynamicSlots);

        $page = new PageViewModel(
            title: $document->title,
            slug: $document->slug ?? 'home',
            locale: $locale->code,
            direction: $locale->direction,
            compiledHtml: $hydratedHtml,
            compiledCss: $compiled !== null ? $compiled->compiled_css : '',
        );

        return view($this->resolveView('layouts.app'), [
            'page' => $page,
        ]);
    }

    public function blog(Request $request): View
    {
        $postType = PostType::query()->where('slug', 'post')->where('is_public', true)->first();
        if ($postType === null) {
            $locale = $this->locales->current();

            return view($this->resolveView('storefront.archive'), [
                'page' => new PageViewModel(title: 'وبلاگ', slug: 'blog', locale: $locale->code, direction: $locale->direction, compiledHtml: ''),
                'heading' => 'وبلاگ',
                'subheading' => 'آخرین مقالات و نوشته‌ها',
                'items' => collect(),
                'paginator' => null,
            ]);
        }

        return $this->renderPostTypeArchive($postType);
    }

    public function archiveOrPage(Request $request, string $postType): View|RedirectResponse
    {
        $type = PostType::query()
            ->where('slug', $postType)
            ->where('is_public', true)
            ->where('has_archive', true)
            ->first();

        if ($type !== null) {
            return $this->renderPostTypeArchive($type);
        }

        return $this->show($request, $postType);
    }

    public function singleEntry(Request $request, string $postType, string $slug): View|RedirectResponse
    {
        $type = PostType::query()->where('slug', $postType)->where('is_public', true)->first();
        if ($type === null) {
            return $this->show($request, "{$postType}/{$slug}");
        }

        $locale = $this->locales->current();

        $translation = EntryTranslation::query()
            ->where('post_type_id', $type->id)
            ->where('slug', $slug)
            ->where('locale', $locale->code)
            ->first()
            ?? EntryTranslation::query()
                ->where('post_type_id', $type->id)
                ->where('slug', $slug)
                ->where('locale', 'fa')
                ->first();

        if ($translation === null) {
            abort(404);
        }

        $entry = Entry::query()
            ->where('id', $translation->entry_id)
            ->where('status', 'published')
            ->first();

        if ($entry === null) {
            abort(404);
        }

        return view($this->resolveView('storefront.single'), [
            'page' => new PageViewModel(
                title: $translation->title,
                slug: $translation->slug,
                locale: $locale->code,
                direction: $locale->direction,
                compiledHtml: '',
                metaDescription: $translation->excerpt,
            ),
            'postType' => $type,
            'entry' => $entry,
            'translation' => $translation,
        ]);
    }

    public function taxonomy(Request $request, string $slug): View
    {
        $taxonomy = Taxonomy::query()->where('slug', $slug)->firstOrFail();
        $locale = $this->locales->current();

        $entryIds = DB::table('entry_terms')
            ->join('terms', 'terms.id', '=', 'entry_terms.term_id')
            ->where('terms.taxonomy_id', $taxonomy->id)
            ->pluck('entry_terms.entry_id')
            ->unique()
            ->all();

        $paginator = Entry::query()
            ->with(['postType', 'translations'])
            ->whereIn('id', $entryIds)
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->paginate(12);

        $items = $paginator->getCollection()->map(function (Entry $entry) use ($locale): array {
            $t = $entry->translations->firstWhere('locale', $locale->code)
                ?? $entry->translations->firstWhere('locale', 'fa');
            $typeSlug = $entry->postType->slug ?? 'post';

            return [
                'title' => $t->title ?? 'بدون عنوان',
                'excerpt' => $t->excerpt ?? null,
                'url' => '/'.$typeSlug.'/'.($t->slug ?? $entry->id),
                'published_at' => $entry->published_at?->format('Y-m-d'),
            ];
        });

        return view($this->resolveView('storefront.archive'), [
            'page' => new PageViewModel(
                title: $taxonomy->label,
                slug: "taxonomy/{$taxonomy->slug}",
                locale: $locale->code,
                direction: $locale->direction,
                compiledHtml: '',
            ),
            'heading' => $taxonomy->label,
            'subheading' => null,
            'items' => $items,
            'paginator' => $paginator,
        ]);
    }

    public function search(Request $request): View
    {
        $locale = $this->locales->current();
        $query = trim((string) $request->query('q', ''));
        $results = $query !== '' ? $this->search->search($query, $locale->code, limit: 25) : [];

        return view($this->resolveView('storefront.search'), [
            'page' => new PageViewModel(
                title: $query !== '' ? "جستجو: {$query}" : 'جستجو',
                slug: 'search',
                locale: $locale->code,
                direction: $locale->direction,
                compiledHtml: '',
            ),
            'query' => $query,
            'results' => $results,
        ]);
    }

    public function searchAutocomplete(Request $request): JsonResponse
    {
        $locale = $this->locales->current();
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['items' => []]);
        }

        $results = $this->search->search($query, $locale->code, limit: 8);

        return response()->json([
            'items' => array_map(static fn (array $item): array => [
                'title' => (string) $item['title'],
                'url' => (string) $item['url'],
                'type' => (string) $item['document_type'],
            ], $results),
        ]);
    }

    public function resolveFallback(Request $request): View|RedirectResponse
    {
        $path = trim($request->getPathInfo(), '/');

        return $this->show($request, $path);
    }

    private function renderPostTypeArchive(PostType $postType): View
    {
        $locale = $this->locales->current();

        $paginator = Entry::query()
            ->with('translations')
            ->where('post_type_id', $postType->id)
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->paginate(12);

        $items = $paginator->getCollection()->map(function (Entry $entry) use ($postType, $locale): array {
            $t = $entry->translations->firstWhere('locale', $locale->code)
                ?? $entry->translations->firstWhere('locale', 'fa');

            return [
                'title' => $t->title ?? 'بدون عنوان',
                'excerpt' => $t->excerpt ?? null,
                'url' => '/'.$postType->slug.'/'.($t->slug ?? $entry->id),
                'published_at' => $entry->published_at?->format('Y-m-d'),
            ];
        });

        return view($this->resolveView('storefront.archive'), [
            'page' => new PageViewModel(
                title: $postType->plural_label,
                slug: $postType->slug,
                locale: $locale->code,
                direction: $locale->direction,
                compiledHtml: '',
            ),
            'heading' => $postType->plural_label,
            'subheading' => null,
            'items' => $items,
            'paginator' => $paginator,
        ]);
    }

    private function resolveView(string $name): string
    {
        if ($this->themes !== null) {
            return $this->themes->resolveView($name);
        }

        return 'novera-default::'.$name;
    }
}
