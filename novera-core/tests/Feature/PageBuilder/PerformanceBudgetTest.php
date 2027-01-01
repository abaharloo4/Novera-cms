<?php

declare(strict_types=1);

use App\Forms\Models\Form;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;
use App\PageBuilder\Domain\CompilerService;
use Illuminate\Support\Facades\DB;

it('keeps reference page within performance budgets and records baseline metrics', function (): void {
    $fixturePath = base_path('tests/fixtures/reference-page.json');
    /** @var array<string, mixed> $payload */
    $payload = json_decode((string) file_get_contents($fixturePath), true, 512, JSON_THROW_ON_ERROR);

    $form = Form::query()->create([
        'slug' => 'perf-contact-form',
        'title' => 'فرم تماس مرجع',
        'fields_json' => [
            ['name' => 'name', 'label' => 'نام', 'type' => 'text', 'required' => true],
            ['name' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'required' => true],
        ],
        'success_message' => 'ثبت شد.',
        'is_active' => true,
    ]);

    $author = User::factory()->create();
    $documents = app(DocumentService::class);
    $doc = $documents->create(
        title: 'صفحه‌ی مرجع کارایی',
        docType: 'page',
        locale: 'fa',
        slug: 'reference-perf-page',
        initialPayload: $payload,
        authorId: (int) $author->id,
    );
    $documents->publish($doc, (string) $author->id);

    $compiled = app(CompilerService::class)->compile($payload);
    $compiledCssGzip = strlen((string) gzencode($compiled['css'], 9));

    $manifestPath = public_path('build/manifest.json');
    $baseCssGzip = 0;
    $baseJsGzip = 0;
    if (is_file($manifestPath)) {
        /** @var array<string, array{file?: string}> $manifest */
        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $cssFile = $manifest['resources/css/app.css']['file'] ?? null;
        if (is_string($cssFile) && is_file(public_path('build/'.$cssFile))) {
            $baseCssGzip = strlen((string) gzencode((string) file_get_contents(public_path('build/'.$cssFile)), 9));
        }
        $jsFile = $manifest['resources/js/app.js']['file'] ?? null;
        if (is_string($jsFile) && is_file(public_path('build/'.$jsFile))) {
            $baseJsGzip = strlen((string) gzencode((string) file_get_contents(public_path('build/'.$jsFile)), 9));
        }
    }

    $totalCssGzip = $baseCssGzip + $compiledCssGzip;

    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->get('/reference-perf-page')->assertOk();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    $html = (string) $response->getContent();
    $elementCount = preg_match_all('/<[a-zA-Z][a-zA-Z0-9\-]*\b/', $html);

    preg_match_all('/\b(?:src|href)="((?:https?:)?\/\/[^"]+)"/i', $html.$compiled['css'], $urlMatches);
    $externalUrls = array_values(array_filter(
        $urlMatches[1],
        static fn (string $u): bool => ! str_starts_with($u, 'http://127.0.0.1') && ! str_starts_with($u, 'http://localhost'),
    ));

    fwrite(STDERR, sprintf(
        "\n[PERF BASELINE] css_base_gzip=%dB css_compiled_gzip=%dB css_total_gzip=%dB js_base_gzip=%dB elements=%d queries=%d external_urls=%d form_id=%d\n",
        $baseCssGzip,
        $compiledCssGzip,
        $totalCssGzip,
        $baseJsGzip,
        $elementCount,
        $queryCount,
        count($externalUrls),
        $form->id,
    ));

    expect($totalCssGzip)->toBeLessThanOrEqual(30 * 1024);
    expect($baseJsGzip)->toBeLessThanOrEqual(25 * 1024);
    expect($externalUrls)->toBe([]);
    expect($queryCount)->toBeLessThanOrEqual(15);
});
