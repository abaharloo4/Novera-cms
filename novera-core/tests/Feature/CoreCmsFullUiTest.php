<?php

declare(strict_types=1);

use App\Api\Domain\SsrfGuard;
use App\Content\Actions\EntryManager;
use App\Content\Models\Menu;
use App\Content\Models\MenuItem;
use App\Content\Models\PostType;
use App\Content\Models\Taxonomy;
use App\Core\Actions\RbacManager;
use App\Core\Contracts\HookBusInterface;
use App\Core\Models\Role;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\ContentSanitizer;
use App\PageBuilder\Domain\SlotHydrator;
use App\Plugins\Actions\LicenseClient;
use App\SeoSearch\Contracts\SearchProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

it('renders admin Filament resources for authenticated admin user', function () {
    $user = User::factory()->create();
    $role = Role::query()->firstOrCreate(
        ['slug' => RbacManager::SUPER_ADMIN_SLUG],
        ['name' => 'Super Admin'],
    );
    $user->roles()->attach($role->id);

    $this->actingAs($user)->get('/admin/plugins')->assertOk();
    $this->actingAs($user)->get('/admin/entries')->assertOk();
    $this->actingAs($user)->get('/admin/field-groups')->assertOk();
    $this->actingAs($user)->get('/admin/taxonomies')->assertOk();
    $this->actingAs($user)->get('/admin/menus')->assertOk();
    $this->actingAs($user)->get('/admin/media')->assertOk();
    $this->actingAs($user)->get('/admin/settings')->assertOk();
    $this->actingAs($user)->get('/admin/audit-logs')->assertOk();
});

it('renders Storefront blog, single CPT entry, taxonomy archive, search, and strict CSP headers', function () {
    $postType = PostType::query()->create([
        'slug' => 'post',
        'singular_label' => 'مقاله',
        'plural_label' => 'مقالات',
        'is_system' => true,
        'is_public' => true,
        'has_archive' => true,
    ]);

    $entry = app(EntryManager::class)->create(
        postType: $postType,
        locale: 'fa',
        title: 'آشنایی با نوورا',
        slug: 'intro-novera',
        contentHtml: '<p>متن آزمایشی مقاله</p>',
        excerpt: 'خلاصه مقاله نوورا',
        status: 'published',
    );

    $taxonomy = Taxonomy::query()->create([
        'slug' => 'news',
        'label' => 'اخبار',
        'is_hierarchical' => true,
        'is_system' => false,
        'post_types_json' => ['post'],
    ]);

    $termId = DB::table('terms')->insertGetId([
        'taxonomy_id' => $taxonomy->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('entry_terms')->insert([
        'entry_id' => $entry->id,
        'term_id' => $termId,
    ]);

    app(SearchProviderInterface::class)->index(
        documentType: 'post',
        documentId: (string) $entry->id,
        locale: 'fa',
        title: 'آشنایی با نوورا',
        slug: 'intro-novera',
        body: 'متن آزمایشی مقاله',
        url: '/post/intro-novera',
    );

    $menu = Menu::query()->create([
        'slug' => 'main-header',
        'location' => 'header',
        'locale' => 'fa',
        'name' => 'منوی اصلی',
    ]);
    MenuItem::query()->create([
        'menu_id' => $menu->id,
        'label' => 'وبلاگ',
        'url' => '/blog',
        'target' => '_self',
        'sort_order' => 1,
    ]);

    $blogRes = $this->get('/blog');
    $blogRes->assertOk();
    $blogRes->assertSee('آشنایی با نوورا');
    $blogRes->assertSee('منوی اصلی', false);
    $csp = (string) $blogRes->headers->get('Content-Security-Policy');
    expect($csp)->not->toContain("'unsafe-eval'");
    expect($csp)->not->toContain("script-src 'self' 'unsafe-inline'");

    $this->get('/post/intro-novera')->assertOk()->assertSee('متن آزمایشی مقاله', false);
    $this->get('/taxonomy/news')->assertOk()->assertSee('آشنایی با نوورا');
    $this->get('/search?q=نوورا')->assertOk()->assertSee('آشنایی با نوورا');
    $this->getJson('/search/autocomplete?q=نوورا')->assertOk()->assertJsonPath('items.0.url', '/post/intro-novera');
});

it('hydrates builder slots via SlotHydrator and resolves fallback pages', function () {
    app(HookBusInterface::class)->addFilter('builder.render.slots', static function (array $slots): array {
        $slots['promo_banner'] = '<div class="promo-active">تخفیف ویژه</div>';

        return $slots;
    });

    $hydrator = app(SlotHydrator::class);
    $result = $hydrator->hydrate('<section><div data-nv-slot="promo_banner">پیش‌فرض</div></section>');
    expect($result)->toContain('تخفیف ویژه');

    $service = app(DocumentService::class);
    $doc = $service->create(
        title: 'درباره ما',
        slug: 'about-us',
        locale: 'fa',
    );
    $service->saveDraft($doc, [
        'schema_version' => 1,
        'sections' => [
            [
                'id' => 'root',
                'type' => 'section',
                'props' => [],
                'children' => [
                    ['id' => 'h1', 'type' => 'heading', 'settings' => ['text' => 'صفحه درباره ما', 'level' => 1], 'children' => []],
                ],
            ],
        ],
    ]);
    $service->publish($doc);

    $this->get('/about-us')->assertOk()->assertSee('صفحه درباره ما');
});

it('seeds complete Persian Storefront pages, menus, and blog posts via DatabaseSeeder', function () {
    $this->seed();

    $this->get('/')->assertOk()->assertSee('سایت حرفه‌ای خود را با نوورا CMS بسازید');
    $this->get('/about-us')->assertOk()->assertSee('درباره نوورا');
    $this->get('/contact')->assertOk()->assertSee('ارتباط با ما');
    $this->get('/blog')->assertOk()->assertSee('شروع کار با نوورا CMS');
});

it('activates and refreshes cloud license tokens and stores expires_at', function () {
    Http::fake([
        '*/api/v1/cloud/licenses/activate' => Http::response([
            'status' => 'activated',
            'expires_at' => '2027-12-01T00:00:00Z',
            'grace_until' => '2027-12-15T00:00:00Z',
            'token' => [
                'key_id' => 'ed25519_test',
                'raw_payload_json' => '{"license_id":1}',
                'signature_b64' => 'c2ln',
            ],
        ], 200),
    ]);

    $client = app(LicenseClient::class);
    $cached = $client->activateWithCloud('builder-pro', 'NVR-TEST-1234-5678', 'example.ir');

    expect($cached->expires_at)->not->toBeNull();
    expect($cached->grace_until)->not->toBeNull();
    expect($client->refreshAll())->toBe(1);
});

it('blocks DOM XSS, obfuscated URLs, nested CSS injections, and SSRF .local hosts', function () {
    $dirty = '<p>سلام</p><img src="https://example.com/a.png" onerror="alert(1)"><a href="java&#x09;script:alert(1)" target="_blank">کلیک</a><script>evil()</script>';
    $clean = ContentSanitizer::sanitizeHtml($dirty);

    expect($clean)->toContain('<p>سلام</p>')
        ->not->toContain('onerror')
        ->not->toContain('javascript')
        ->not->toContain('<script>')
        ->toContain('rel="noopener noreferrer"');

    expect(ContentSanitizer::sanitizeUrl('//evil.com/x'))->toBe('#');
    expect(ContentSanitizer::sanitizeUrl('/\evil.com/x'))->toBe('#');
    expect(ContentSanitizer::sanitizeCssValue('uurl(rl(https://evil.com))'))->not->toContain('url(');

    expect(fn () => SsrfGuard::assertSafeUrl('https://internal.local/hook'))
        ->toThrow(InvalidArgumentException::class);
});
