<?php

declare(strict_types=1);

namespace App\Content\Actions;

use App\Content\Models\PostType;
use App\Content\Models\Taxonomy;

final class ContentTypeManager
{
    /**
     * @param  list<string>  $supports
     */
    public function registerPostType(
        string $slug,
        string $singularLabel,
        string $pluralLabel,
        ?string $icon = null,
        bool $isSystem = false,
        bool $isPublic = true,
        bool $hasArchive = true,
        array $supports = ['title', 'editor', 'thumbnail', 'revisions', 'builder'],
    ): PostType {
        return PostType::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'singular_label' => $singularLabel,
                'plural_label' => $pluralLabel,
                'icon' => $icon,
                'is_system' => $isSystem,
                'is_public' => $isPublic,
                'has_archive' => $hasArchive,
                'supports_json' => $supports,
            ],
        );
    }

    /**
     * @param  list<string>  $postTypes
     */
    public function registerTaxonomy(
        string $slug,
        string $label,
        bool $isHierarchical = false,
        bool $isSystem = false,
        array $postTypes = ['post'],
    ): Taxonomy {
        return Taxonomy::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'label' => $label,
                'is_hierarchical' => $isHierarchical,
                'is_system' => $isSystem,
                'post_types_json' => $postTypes,
            ],
        );
    }

    public function seedBuiltInTypes(): void
    {
        $this->registerPostType(
            slug: 'page',
            singularLabel: 'برگه',
            pluralLabel: 'برگه‌ها',
            icon: 'heroicon-o-document-text',
            isSystem: true,
            hasArchive: false,
        );

        $this->registerPostType(
            slug: 'post',
            singularLabel: 'نوشته',
            pluralLabel: 'نوشته‌ها',
            icon: 'heroicon-o-newspaper',
            isSystem: true,
            hasArchive: true,
        );

        $this->registerTaxonomy(
            slug: 'category',
            label: 'دسته‌بندی',
            isHierarchical: true,
            isSystem: true,
            postTypes: ['post'],
        );

        $this->registerTaxonomy(
            slug: 'tag',
            label: 'برچسب',
            isHierarchical: false,
            isSystem: true,
            postTypes: ['post'],
        );
    }
}
