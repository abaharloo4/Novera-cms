<?php

declare(strict_types=1);

namespace App\Filament\Resources\Entries\Pages;

use App\Content\Actions\EntryManager;
use App\Content\Models\Entry;
use App\Filament\Resources\Entries\EntryResource;
use App\PageBuilder\Models\BuilderDocument;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditEntry extends EditRecord
{
    protected static string $resource = EntryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_builder')
                ->label('ویرایش در صفحه‌ساز')
                ->icon(Heroicon::OutlinedPaintBrush)
                ->color('info')
                ->action(function (): void {
                    /** @var Entry $entry */
                    $entry = $this->record;
                    $fa = $entry->translation('fa');
                    $slug = $fa->slug ?? "entry-{$entry->id}";
                    $title = $fa->title ?? "نوشته #{$entry->id}";

                    $doc = BuilderDocument::query()->firstOrCreate(
                        ['slug' => $slug, 'locale' => 'fa'],
                        [
                            'title' => $title,
                            'doc_type' => 'page',
                            'status' => $entry->status === 'published' ? 'published' : 'draft',
                            'schema_version' => 1,
                            'document_json' => ['version' => 1, 'root' => ['id' => 'root', 'type' => 'Section', 'props' => [], 'children' => []]],
                        ],
                    );

                    $this->redirect(route('novera.builder.edit', $doc));
                }),
            Action::make('restore_revision')
                ->label('بازگردانی نسخه')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->form([
                    Select::make('version')
                        ->label('نسخه')
                        ->options(function (): array {
                            /** @var Entry $entry */
                            $entry = $this->record;

                            return $entry->revisions()
                                ->where('locale', 'fa')
                                ->orderByDesc('version')
                                ->get()
                                ->mapWithKeys(fn ($rev): array => [
                                    $rev->version => "نسخه {$rev->version} — {$rev->created_at->format('Y-m-d H:i')}",
                                ])
                                ->all();
                        })
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Entry $entry */
                    $entry = $this->record;
                    app(EntryManager::class)->restoreRevision(
                        entry: $entry,
                        version: (int) $data['version'],
                        locale: 'fa',
                        authorId: auth()->id() ? (int) auth()->id() : null,
                    );

                    Notification::make()->title('نسخه انتخاب‌شده با موفقیت بازگردانی شد.')->success()->send();
                    $this->fillForm();
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Entry $entry */
        $entry = $this->record;
        $fa = $entry->translation('fa');

        $data['translations_data'] = [
            'fa' => [
                'title' => $fa->title ?? '',
                'slug' => $fa->slug ?? '',
                'excerpt' => $fa->excerpt ?? '',
                'content_html' => $fa->content_html ?? '',
                'custom_fields' => $fa->custom_fields_json ?? [],
            ],
        ];

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Entry $record */
        $record->update([
            'post_type_id' => (int) $data['post_type_id'],
            'status' => (string) ($data['status'] ?? 'draft'),
            'published_at' => $data['published_at'] ?? $record->published_at,
        ]);

        $translations = is_array($data['translations_data'] ?? null) ? $data['translations_data'] : [];
        $fa = is_array($translations['fa'] ?? null) ? $translations['fa'] : [];

        $manager = app(EntryManager::class);
        $authorId = auth()->id() ? (int) auth()->id() : null;

        $manager->saveTranslation(
            entry: $record,
            locale: 'fa',
            title: (string) ($fa['title'] ?? ''),
            slug: (string) ($fa['slug'] ?? ''),
            contentHtml: is_string($fa['content_html'] ?? null) ? $fa['content_html'] : null,
            excerpt: is_string($fa['excerpt'] ?? null) ? $fa['excerpt'] : null,
            customFieldValues: is_array($fa['custom_fields'] ?? null) ? $fa['custom_fields'] : [],
            authorId: $authorId,
        );

        return $record;
    }
}
