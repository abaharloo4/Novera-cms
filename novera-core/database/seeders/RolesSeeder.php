<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Actions\RbacManager;
use Illuminate\Database\Seeder;

final class RolesSeeder extends Seeder
{
    public function run(RbacManager $rbac): void
    {
        $rbac->ensureRole(RbacManager::SUPER_ADMIN_SLUG, 'مدیر کل', isSystem: true);
        $contentManager = $rbac->ensureRole('content-manager', 'مدیر محتوا');

        $permissions = [
            // Core / System
            ['users.manage', 'core', 'مدیریت کاربران'],
            ['users.view', 'core', 'مشاهده کاربران'],
            ['users.create', 'core', 'ایجاد کاربر'],
            ['users.edit', 'core', 'ویرایش کاربر'],
            ['users.delete', 'core', 'حذف کاربر'],

            ['plugins.manage', 'plugins', 'مدیریت افزونه‌ها'],
            ['plugins.view', 'plugins', 'مشاهده افزونه‌ها'],
            ['plugins.create', 'plugins', 'نصب افزونه'],
            ['plugins.edit', 'plugins', 'ویرایش افزونه'],
            ['plugins.delete', 'plugins', 'حذف افزونه'],

            ['settings.read', 'core', 'خواندن تنظیمات'],
            ['settings.write', 'core', 'ویرایش تنظیمات'],
            ['settings.view', 'core', 'مشاهده تنظیمات'],
            ['settings.create', 'core', 'ایجاد تنظیم'],
            ['settings.edit', 'core', 'ویرایش تنظیم'],
            ['settings.delete', 'core', 'حذف تنظیم'],

            ['webhooks.manage', 'api', 'مدیریت وبهوک‌ها'],

            // Content
            ['entries.read', 'content', 'خواندن محتوا'],
            ['entries.write', 'content', 'نوشتن محتوا'],
            ['entries.publish', 'content', 'انتشار محتوا'],
            ['entries.view', 'content', 'مشاهده محتوا'],
            ['entries.create', 'content', 'ایجاد محتوا'],
            ['entries.edit', 'content', 'ویرایش محتوا'],
            ['entries.delete', 'content', 'حذف محتوا'],

            // Media
            ['media.read', 'media', 'خواندن رسانه'],
            ['media.write', 'media', 'آپلود رسانه'],
            ['media.delete', 'media', 'حذف رسانه'],
            ['media.view', 'media', 'مشاهده رسانه'],
            ['media.create', 'media', 'ایجاد رسانه'],
            ['media.edit', 'media', 'ویرایش رسانه'],

            // Page Builder
            ['builder.edit', 'builder', 'ویرایش پیش‌نویس صفحه‌ساز'],
            ['builder.publish', 'builder', 'انتشار صفحات بیلدر'],
            ['builder.view', 'builder', 'مشاهده اسناد بیلدر'],
            ['builder.create', 'builder', 'ایجاد سند بیلدر'],
            ['builder.delete', 'builder', 'حذف سند بیلدر'],
        ];

        foreach ($permissions as [$name, $module, $label]) {
            $rbac->registerPermission($name, $module, $label);
        }

        $rbac->syncRolePermissions($contentManager, [
            'entries.read',
            'entries.write',
            'entries.publish',
            'entries.view',
            'entries.create',
            'entries.edit',
            'entries.delete',
            'media.read',
            'media.write',
            'media.delete',
            'media.view',
            'media.create',
            'media.edit',
            'builder.edit',
            'builder.publish',
            'builder.view',
            'builder.create',
            'builder.delete',
        ]);
    }
}
