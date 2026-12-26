<?php

declare(strict_types=1);

use App\Content\Actions\ContentTypeManager;
use App\Content\Actions\CustomFieldManager;
use App\Content\Actions\EntryManager;
use App\Content\Models\EntryMetaIndex;
use App\Content\Models\PostType;
use App\Core\Actions\AuditLogger;
use App\Core\Domain\HookBus;
use Illuminate\Support\Carbon;

it('seeds built-in types and creates a custom post type with filterable custom fields', function (): void {
    $types = new ContentTypeManager;
    $types->seedBuiltInTypes();

    expect(PostType::query()->where('slug', 'page')->exists())->toBeTrue();
    expect(PostType::query()->where('slug', 'post')->exists())->toBeTrue();

    $portfolio = $types->registerPostType('portfolio', 'نمونه‌کار', 'نمونه‌کارها');

    $fields = new CustomFieldManager;
    $group = $fields->createGroup('portfolio-meta', 'مشخصات پروژه', ['portfolio']);
    $fields->addField($group, 'client', 'نام مشتری', 'text', isRequired: true, isFilterable: true);
    $fields->addField($group, 'year', 'سال اجرا', 'number', isFilterable: true);

    $entries = new EntryManager($fields, new HookBus, new AuditLogger);

    $entry = $entries->create(
        postType: $portfolio,
        locale: 'fa',
        title: 'طراحي سايت نوورا',
        slug: 'novera-website',
        customFieldValues: ['client' => 'شركت نوورا', 'year' => '1404'],
        status: 'published',
    );

    $fa = $entry->translation('fa');
    expect($fa)->not->toBeNull();
    expect($fa?->title)->toBe('طراحی سایت نوورا');
    expect($fa?->custom_fields_json)->toMatchArray(['client' => 'شرکت نوورا', 'year' => 1404.0]);

    $indexed = EntryMetaIndex::query()
        ->where('entry_id', $entry->id)
        ->where('field_key', 'client')
        ->first();

    expect($indexed?->value_string)->toBe('شرکت نوورا');
});

it('rejects missing required custom fields', function (): void {
    $types = new ContentTypeManager;
    $portfolio = $types->registerPostType('portfolio', 'نمونه‌کار', 'نمونه‌کارها');

    $fields = new CustomFieldManager;
    $group = $fields->createGroup('portfolio-meta', 'مشخصات پروژه', ['portfolio']);
    $fields->addField($group, 'client', 'نام مشتری', 'text', isRequired: true);

    $entries = new EntryManager($fields, new HookBus, new AuditLogger);

    $entries->create(
        postType: $portfolio,
        locale: 'fa',
        title: 'پروژه بدون مشتری',
        slug: 'no-client',
    );
})->throws(InvalidArgumentException::class);

it('supports multilingual translations, revisions restore, and scheduled publishing', function (): void {
    $types = new ContentTypeManager;
    $types->seedBuiltInTypes();
    $postType = PostType::query()->where('slug', 'post')->firstOrFail();

    $hooks = new HookBus;
    $publishedCount = 0;
    $hooks->addAction('content.entry.published', function () use (&$publishedCount): void {
        $publishedCount++;
    });

    $entries = new EntryManager(new CustomFieldManager, $hooks, new AuditLogger);

    $entry = $entries->create(
        postType: $postType,
        locale: 'fa',
        title: 'نسخه اول',
        slug: 'first-post',
        contentHtml: '<p>متن اول</p>',
        status: 'draft',
    );

    $entries->saveTranslation($entry, 'en', 'First Post', 'first-post', '<p>English body</p>');
    $entries->saveTranslation($entry, 'fa', 'نسخه دوم', 'first-post', '<p>متن دوم</p>');

    expect($entry->translation('fa')?->title)->toBe('نسخه دوم');
    expect($entry->translation('en')?->title)->toBe('First Post');

    $entries->restoreRevision($entry, version: 1, locale: 'fa');
    expect($entry->translation('fa')?->title)->toBe('نسخه اول');

    $entries->schedule($entry, Carbon::now('UTC')->subMinute());
    $count = $entries->publishDueScheduled();

    $entry->refresh();
    expect($count)->toBe(1);
    expect($entry->status)->toBe('published');
    expect($publishedCount)->toBe(1);
});
