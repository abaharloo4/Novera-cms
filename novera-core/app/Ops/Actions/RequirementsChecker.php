<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Pre-installation requirements checker.
 * Validates PHP version, extensions, PDO drivers, writable paths, .env, and DB connectivity.
 */
final class RequirementsChecker
{
    /** @var list<string> */
    private const array REQUIRED_EXTENSIONS = [
        'pdo',
        'mbstring',
        'openssl',
        'json',
        'ctype',
        'fileinfo',
        'tokenizer',
        'xml',
    ];

    /** @var list<string> */
    private const array RECOMMENDED_EXTENSIONS = [
        'sodium',
        'intl',
        'gd',
        'exif',
    ];

    /** @var list<string> */
    private const array REQUIRED_PDO_DRIVERS = ['mysql', 'pgsql', 'sqlite'];

    /** @var list<string> */
    private const array WRITABLE_PATHS = [
        'storage',
        'storage/framework',
        'storage/logs',
        'bootstrap/cache',
        'public',
    ];

    public const MIN_PHP_VERSION = '8.3.0';

    /**
     * @return array{
     *     ok: bool,
     *     php_version: string,
     *     php_ok: bool,
     *     missing_extensions: list<string>,
     *     missing_recommended: list<string>,
     *     missing_pdo_drivers: list<string>,
     *     writable: array<string, bool>,
     *     env_exists: bool,
     *     db_ok: bool,
     *     db_error: string|null,
     *     composer_installed: bool
     * }
     */
    public function check(?string $phpVersion = null): array
    {
        $currentPhp = $phpVersion ?? PHP_VERSION;
        $phpOk = version_compare($currentPhp, self::MIN_PHP_VERSION, '>=');

        $result = [
            'ok' => $phpOk,
            'php_version' => $currentPhp,
            'php_ok' => $phpOk,
            'missing_extensions' => [],
            'missing_recommended' => [],
            'missing_pdo_drivers' => [],
            'writable' => [],
            'env_exists' => is_file(base_path('.env')),
            'db_ok' => false,
            'db_error' => null,
            'composer_installed' => is_file(base_path('vendor/autoload.php')),
        ];

        // Extensions
        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            if (! extension_loaded($ext)) {
                $result['missing_extensions'][] = $ext;
                $result['ok'] = false;
            }
        }

        foreach (self::RECOMMENDED_EXTENSIONS as $ext) {
            if (! extension_loaded($ext)) {
                $result['missing_recommended'][] = $ext;
            }
        }

        // PDO drivers
        $availableDrivers = \PDO::getAvailableDrivers();
        foreach (self::REQUIRED_PDO_DRIVERS as $driver) {
            if (! in_array($driver, $availableDrivers, true)) {
                $result['missing_pdo_drivers'][] = $driver;
                $result['ok'] = false;
            }
        }

        // Writable paths
        foreach (self::WRITABLE_PATHS as $path) {
            $fullPath = base_path($path);
            $result['writable'][$path] = is_dir($fullPath) && is_writable($fullPath);
            if (! $result['writable'][$path]) {
                $result['ok'] = false;
            }
        }

        // Database connectivity
        try {
            DB::connection()->getPdo();
            $result['db_ok'] = true;
        } catch (\Throwable $e) {
            $result['db_ok'] = false;
            $result['db_error'] = $e->getMessage();
            $result['ok'] = false;
        }

        return $result;
    }

    /**
     * @param  array{
     *     ok: bool,
     *     php_version: string,
     *     php_ok: bool,
     *     missing_extensions: list<string>,
     *     missing_recommended: list<string>,
     *     missing_pdo_drivers: list<string>,
     *     writable: array<string, bool>,
     *     env_exists: bool,
     *     db_ok: bool,
     *     db_error: string|null,
     *     composer_installed: bool
     * }  $result
     * @return array{ok: bool, messages: list<string>}
     */
    public function getMessages(array $result): array
    {
        $messages = [];

        if (! $result['php_ok']) {
            $messages[] = 'نسخه PHP باید حداقل '.self::MIN_PHP_VERSION.' باشد (فعلی: '.$result['php_version'].').';
        }

        foreach ($result['missing_extensions'] as $ext) {
            $messages[] = 'بسته PHP نصب نشده: '.$ext.'.';
        }

        foreach ($result['missing_pdo_drivers'] as $driver) {
            $messages[] = 'درایور PDO موجود نیست: '.$driver.'.';
        }

        foreach ($result['writable'] as $path => $writable) {
            if (! $writable) {
                $messages[] = 'مسیر قابل نوشتن نیست: '.$path.'.';
            }
        }

        if (! $result['env_exists']) {
            $messages[] = 'فایل .env وجود ندارد. نسخه .env.example را کپی کنید.';
        }

        if (! $result['db_ok']) {
            $messages[] = 'اتصال به دیتابیس برقرار نشد: '.$result['db_error'].'.';
        }

        if (! $result['composer_installed']) {
            $messages[] = 'بسته‌های Composer نصب نشده‌اند. (`composer install` را اجرا کنید).';
        }

        return [
            'ok' => $result['ok'],
            'messages' => $messages,
        ];
    }
}
