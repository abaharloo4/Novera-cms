<?php

declare(strict_types=1);

namespace App\Content\Actions;

use App\Content\Models\Entry;
use App\Content\Models\EntryMetaIndex;
use App\Content\Models\FieldDefinition;
use App\Content\Models\FieldGroup;
use App\Content\Models\PostType;
use App\Localization\Domain\PersianNormalizer;
use InvalidArgumentException;

final class CustomFieldManager
{
    /**
     * @param  list<string>  $targetPostTypes
     */
    public function createGroup(string $slug, string $title, array $targetPostTypes, int $sortOrder = 0): FieldGroup
    {
        return FieldGroup::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'title' => PersianNormalizer::normalize($title),
                'target_post_types_json' => $targetPostTypes,
                'sort_order' => $sortOrder,
            ],
        );
    }

    /**
     * @param  array<string, mixed>|null  $options
     */
    public function addField(
        FieldGroup $group,
        string $key,
        string $label,
        string $type = 'text',
        bool $isRequired = false,
        bool $isFilterable = false,
        ?array $options = null,
        int $sortOrder = 0,
    ): FieldDefinition {
        return FieldDefinition::query()->updateOrCreate(
            ['field_group_id' => $group->id, 'key' => $key],
            [
                'label' => PersianNormalizer::normalize($label),
                'type' => $type,
                'is_required' => $isRequired,
                'is_filterable' => $isFilterable,
                'options_json' => $options,
                'sort_order' => $sortOrder,
            ],
        );
    }

    /**
     * @return list<FieldDefinition>
     */
    public function definitionsFor(PostType $postType): array
    {
        $definitions = [];

        foreach (FieldGroup::query()->with('fields')->orderBy('sort_order')->get() as $group) {
            $targets = $group->target_post_types_json ?? [];
            if (! in_array($postType->slug, $targets, true)) {
                continue;
            }

            foreach ($group->fields as $field) {
                $definitions[] = $field;
            }
        }

        return $definitions;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function validateAndNormalize(PostType $postType, array $values): array
    {
        $definitions = $this->definitionsFor($postType);
        $normalized = [];

        foreach ($definitions as $field) {
            $exists = array_key_exists($field->key, $values) && $values[$field->key] !== null && $values[$field->key] !== '';

            if ($field->is_required && ! $exists) {
                throw new InvalidArgumentException("Required custom field [{$field->key}] is missing.");
            }

            if (! $exists) {
                continue;
            }

            $val = $values[$field->key];

            $normalized[$field->key] = match ($field->type) {
                'number' => is_numeric($val) ? (string) $val : throw new InvalidArgumentException("Field [{$field->key}] must be numeric."),
                'checkbox', 'toggle' => (bool) $val,
                'text', 'textarea', 'select' => is_scalar($val) ? PersianNormalizer::normalize((string) $val) : '',
                default => $val,
            };
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $normalizedValues
     */
    public function syncMetaIndex(Entry $entry, string $locale, PostType $postType, array $normalizedValues): void
    {
        EntryMetaIndex::query()
            ->where('entry_id', $entry->id)
            ->where('locale', $locale)
            ->delete();

        foreach ($this->definitionsFor($postType) as $field) {
            if (! $field->is_filterable || ! array_key_exists($field->key, $normalizedValues)) {
                continue;
            }

            $value = $normalizedValues[$field->key];

            EntryMetaIndex::query()->create([
                'entry_id' => $entry->id,
                'locale' => $locale,
                'field_key' => $field->key,
                'value_string' => is_scalar($value) ? substr((string) $value, 0, 255) : null,
                'value_number' => is_numeric($value) ? (string) $value : null,
            ]);
        }
    }
}
