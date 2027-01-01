<?php

declare(strict_types=1);

use App\Forms\Models\Form;
use App\Forms\Models\FormSubmission;
use App\Models\User;
use App\PageBuilder\Actions\DocumentService;

it('renders an active form block with CSRF, honeypot, and fields on a published page and records submission', function (): void {
    $form = Form::query()->create([
        'slug' => 'contact-slot-test',
        'title' => 'فرم تماس با ما',
        'fields_json' => [
            ['name' => 'name', 'label' => 'نام', 'type' => 'text', 'required' => true],
            ['name' => 'email', 'label' => 'ایمیل', 'type' => 'email', 'required' => true],
            ['name' => 'message', 'label' => 'پیام', 'type' => 'textarea', 'required' => false],
        ],
        'success_message' => 'پیام شما با موفقیت ثبت شد.',
        'is_active' => true,
    ]);

    $author = User::factory()->create();
    $documents = app(DocumentService::class);
    $doc = $documents->create(
        title: 'صفحه تماس',
        docType: 'page',
        locale: 'fa',
        slug: 'contact-page-slot',
        initialPayload: [
            'schema_version' => 3,
            'type' => 'page',
            'sections' => [[
                'id' => 'sec_contact',
                'type' => 'section',
                'children' => [[
                    'id' => 'frm_contact',
                    'type' => 'form',
                    'settings' => ['slug' => $form->slug],
                ]],
            ]],
        ],
        authorId: (int) $author->id,
    );
    $documents->publish($doc, (string) $author->id);

    $response = $this->get('/contact-page-slot');
    $response->assertOk()
        ->assertSee('<form', false)
        ->assertSee('/forms/contact-slot-test', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="_website"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="message"', false);

    $submitResponse = $this->from('/contact-page-slot')->post('/forms/contact-slot-test', [
        'name' => 'امیر',
        'email' => 'amir@example.com',
        'message' => 'سلام تست',
    ]);

    $submitResponse->assertRedirect('/contact-page-slot')
        ->assertSessionHas('success', 'پیام شما با موفقیت ثبت شد.');

    expect(FormSubmission::query()->where('form_id', $form->id)->count())->toBe(1);

    $this->get('/contact-page-slot')
        ->assertOk()
        ->assertSee('پیام شما با موفقیت ثبت شد.', false);
});

it('renders nothing for a missing or inactive form slug on a published page', function (): void {
    $author = User::factory()->create();
    $documents = app(DocumentService::class);
    $doc = $documents->create(
        title: 'صفحه فرم ناموجود',
        docType: 'page',
        locale: 'fa',
        slug: 'missing-form-page',
        initialPayload: [
            'schema_version' => 3,
            'type' => 'page',
            'sections' => [[
                'id' => 'sec_missing',
                'type' => 'section',
                'children' => [[
                    'id' => 'frm_missing',
                    'type' => 'form',
                    'settings' => ['slug' => 'does-not-exist'],
                ]],
            ]],
        ],
        authorId: (int) $author->id,
    );
    $documents->publish($doc, (string) $author->id);

    $this->get('/missing-form-page')
        ->assertOk()
        ->assertDontSee('data-form-slug="does-not-exist"', false)
        ->assertDontSee('/forms/does-not-exist', false)
        ->assertDontSee('<!-- @novera:slot:frm_missing -->', false);
});
