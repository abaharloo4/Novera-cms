<?php

declare(strict_types=1);

namespace App\Filament\Resources\Entries\Pages;

use App\Content\Actions\EntryManager;
use App\Content\Models\PostType;
use App\Filament\Resources\Entries\EntryResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateEntry extends CreateRecord
{
    protected static string $resource = EntryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $postType = PostType::query()->findOrFail((int) $data['post_type_id']);
        $translations = is_array($data['translations_data'] ?? null) ? $data['translations_data'] : [];
        $fa = is_array($translations['fa'] ?? null) ? $translations['fa'] : [];

        $manager = app(EntryManager::class);
        $publishedAt = is_string($data['published_at'] ?? null) ? Carbon::parse($data['published_at']) : null;

        return $manager->create(
            postType: $postType,
            locale: 'fa',
            title: (string) ($fa['title'] ?? ''),
            slug: (string) ($fa['slug'] ?? ''),
            contentHtml: is_string($fa['content_html'] ?? null) ? $fa['content_html'] : null,
            excerpt: is_string($fa['excerpt'] ?? null) ? $fa['excerpt'] : null,
            customFieldValues: is_array($fa['custom_fields'] ?? null) ? $fa['custom_fields'] : [],
            status: (string) ($data['status'] ?? 'draft'),
            authorId: auth()->id() ? (int) auth()->id() : null,
            publishedAt: $publishedAt,
        );
    }
}
