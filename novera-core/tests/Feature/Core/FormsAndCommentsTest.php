<?php

declare(strict_types=1);

use App\Content\Models\Comment;
use App\Content\Models\Entry;
use App\Content\Models\PostType;
use App\Core\Models\OutboxMessage;
use App\Forms\Actions\FormService;
use App\Forms\Models\Form;
use Illuminate\Validation\ValidationException;

it('validates form submissions, blocks honeypot bots, queues admin notification, and exports CSV', function (): void {
    $form = Form::query()->create([
        'slug' => 'contact',
        'title' => 'تماس با ما',
        'notify_email' => 'admin@novera.ir',
        'fields_json' => [
            ['name' => 'full_name', 'label' => 'نام', 'type' => 'text', 'required' => true],
            ['name' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'required' => true],
            ['name' => 'message', 'label' => 'پیام', 'type' => 'textarea', 'required' => false],
        ],
        'is_active' => true,
    ]);

    $service = app(FormService::class);

    // Honeypot must reject
    expect(fn () => $service->submit($form, [
        'full_name' => 'Bot',
        'email' => 'bot@spam.test',
        '_website' => 'https://spam.test',
    ]))->toThrow(ValidationException::class);

    // Valid submission via HTTP endpoint
    $this->postJson(route('novera.forms.submit', 'contact'), [
        'full_name' => 'سارا رضایی',
        'email' => 'sara@example.com',
        'message' => 'سلام، سوال داشتم.',
    ])->assertCreated()->assertJsonPath('status', 'submitted');

    expect($form->submissions()->count())->toBe(1);
    expect(OutboxMessage::query()->where('event_type', 'form.submitted')->exists())->toBeTrue();

    $csv = $service->exportCsv($form);
    expect($csv)->toContain('full_name,email,message');
    expect($csv)->toContain('sara@example.com');

    // CSV formula injection must be neutralized with leading single quote
    $service->submit($form, [
        'full_name' => "=CMD|' /C calc'!A0",
        'email' => 'attacker@example.com',
        'message' => '+1+1',
    ]);
    $csvAfterFormula = $service->exportCsv($form);
    expect($csvAfterFormula)->toContain("'=CMD|' /C calc'!A0");
    expect($csvAfterFormula)->toContain("'+1+1");
});

it('stores polymorphic comments with replies and approved scope', function (): void {
    $postType = PostType::query()->create([
        'slug' => 'post',
        'singular_label' => 'نوشته',
        'plural_label' => 'نوشته‌ها',
        'is_public' => true,
        'has_archive' => true,
    ]);
    $entry = Entry::query()->create([
        'post_type_id' => $postType->id,
        'status' => 'published',
    ]);

    $parent = Comment::query()->create([
        'commentable_type' => Entry::class,
        'commentable_id' => $entry->id,
        'author_name' => 'علی',
        'body' => 'مطلب بسیار مفیدی بود.',
        'status' => 'approved',
    ]);

    Comment::query()->create([
        'commentable_type' => Entry::class,
        'commentable_id' => $entry->id,
        'parent_id' => $parent->id,
        'author_name' => 'مدیر',
        'body' => 'سپاس از دیدگاه شما.',
        'status' => 'pending',
    ]);

    expect(Comment::query()->approved()->count())->toBe(1);
    expect($parent->replies()->count())->toBe(1);
    expect($parent->commentable?->is($entry))->toBeTrue();
});
