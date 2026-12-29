<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class BlockPermissionPolicy
{
    /** @var list<string> */
    private const array RAW_CODE_BLOCKS = ['safe_html', 'raw_html', 'custom_code'];

    /**
     * Check whether a permission set allows using a specific block type or category.
     *
     * @param  list<string>  $permissions
     */
    public function canUseBlock(string $blockType, string $category, array $permissions): bool
    {
        if (in_array('*', $permissions, true)) {
            return true;
        }

        if (in_array($blockType, self::RAW_CODE_BLOCKS, true) && ! in_array('builder.raw_code', $permissions, true)) {
            return false;
        }

        if (in_array("builder.block.{$blockType}", $permissions, true)) {
            return true;
        }

        return in_array("builder.category.{$category}", $permissions, true);
    }
}
