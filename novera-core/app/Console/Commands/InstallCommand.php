<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Ops\Actions\CreateSuperAdmin;
use App\Ops\Actions\EnvWriter;
use App\Ops\Actions\InstallerGuard;
use App\Ops\Actions\RequirementsChecker;
use Illuminate\Console\Command;

final class InstallCommand extends Command
{
    protected $signature = 'novera:install
                            {--db-connection=mysql : Database connection (mysql, pgsql, sqlite)}
                            {--db-host= : Database host}
                            {--db-port= : Database port}
                            {--db-database= : Database name}
                            {--db-username= : Database username}
                            {--db-password= : Database password}
                            {--site-name= : Site name}
                            {--admin-email= : Admin email}
                            {--admin-password= : Admin password}
                            {--locale=fa : Default locale (fa or en)}
                            {--force : Force reinstall if already locked}';

    protected $description = 'Install Novera CMS via CLI (headless)';

    public function __construct(
        private readonly RequirementsChecker $checker,
        private readonly InstallerGuard $guard,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if ($this->guard->isLocked() && ! $this->option('force')) {
            $this->error('نصب‌کننده قبلاً قفل شده است. برای نصب مجدد از --force استفاده کنید.');

            return 1;
        }

        $this->info('بررسی پیش‌نیازها...');

        $result = $this->checker->check();
        $messages = $this->checker->getMessages($result);

        if (! $result['ok']) {
            $this->error('پیش‌نیازها برآورده نیست:');
            foreach ($messages as $msg) {
                $this->line('  • '.$msg);
            }

            return 1;
        }

        $this->info('پیش‌نیازها تایید شدند.');

        // Gather options
        $data = [
            'db_connection' => $this->option('db-connection') ?: 'mysql',
            'db_host' => $this->option('db-host') ?: '127.0.0.1',
            'db_port' => $this->option('db-port') ?: ($this->option('db-connection') === 'pgsql' ? 5432 : 3306),
            'db_database' => $this->option('db-database') ?: 'novera',
            'db_username' => $this->option('db-username') ?: 'root',
            'db_password' => $this->option('db-password') ?: '',
            'site_name' => $this->option('site-name') ?: 'نویرا CMS',
            'admin_email' => $this->option('admin-email'),
            'admin_password' => $this->option('admin-password'),
            'locale' => $this->option('locale') ?: 'fa',
        ];

        // Validate required interactive inputs
        if (empty($data['admin_email'])) {
            $data['admin_email'] = $this->ask('ایمیل مدیریت');
        }
        if (empty($data['admin_password'])) {
            $data['admin_password'] = $this->secret('رمز عبور مدیریت');
        }

        try {
            $this->writeEnv($data);
            $this->info('فایل .env نوشته شد.');

            $this->call('migrate', ['--force' => true]);
            $this->info('مigrations اجرا شدند.');

            $this->call('db:seed', ['--force' => true]);
            $this->info('Seeders اجرا شدند.');

            app(CreateSuperAdmin::class)->handle(
                email: (string) $data['admin_email'],
                password: (string) $data['admin_password'],
            );
            $this->info('کاربر مدیر ایجاد شد.');

            $this->guard->lock(app()->version());
            $this->info('نصب‌کننده قفل شد.');

            $this->info('نصب با موفقیت انجام شد!');

            return 0;
        } catch (\Throwable $e) {
            $this->error('خطا در نصب: '.$e->getMessage());

            return 1;
        }
    }

    /**
     * @param  array<string, string>  $data
     */
    private function writeEnv(array $data): void
    {
        $envPath = base_path('.env');
        $examplePath = base_path('.env.example');

        if (! is_file($envPath) && is_file($examplePath)) {
            copy($examplePath, $envPath);
        }

        $values = [
            'APP_NAME' => (string) $data['site_name'],
            'APP_LOCALE' => (string) $data['locale'],
            'APP_DEBUG' => 'false',
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
            'DB_CONNECTION' => (string) $data['db_connection'],
            'DB_DATABASE' => (string) $data['db_database'],
        ];

        if ($data['db_connection'] !== 'sqlite') {
            $values['DB_HOST'] = (string) $data['db_host'];
            $values['DB_PORT'] = (string) $data['db_port'];
            $values['DB_USERNAME'] = (string) $data['db_username'];
            $values['DB_PASSWORD'] = (string) $data['db_password'];
        }

        app(EnvWriter::class)->set($envPath, $values);
    }
}
