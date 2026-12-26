<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class MakeAdminCommand extends Command
{
    protected $signature = 'cloud:make-admin
        {email : Admin email address}
        {--name= : Admin display name}
        {--password= : Admin password (prompted or generated if omitted)}';

    protected $description = 'Create or promote a verified Cloud admin user safely';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email address.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?? ''));
        if ($name === '') {
            $name = 'Cloud Admin';
        }

        $password = $this->option('password');
        if (! is_string($password) || $password === '') {
            $password = $this->input->isInteractive()
                ? (string) $this->secret('Admin password (leave empty to generate)')
                : '';
        }

        $generated = false;
        if ($password === '') {
            $password = Str::random(24);
            $generated = true;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user === null) {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
        } else {
            $user->forceFill([
                'name' => $name !== '' ? $name : $user->name,
                'password' => $password,
            ]);
        }

        $user->forceFill([
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        $this->info("Cloud admin ready: {$email}");
        if ($generated) {
            $this->warn("Generated password: {$password}");
        }

        return self::SUCCESS;
    }
}
