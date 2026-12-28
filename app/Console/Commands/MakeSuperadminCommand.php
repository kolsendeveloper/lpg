<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class MakeSuperadminCommand extends Command
{
    protected $signature = 'app:make-superadmin {--email=} {--name=} {--password=}';

    protected $description = 'Create or promote a superadmin account (the only way to grant superadmin access)';

    public function handle(): int
    {
        $email = (string) ($this->option('email') ?: $this->ask('Email'));
        $name = (string) ($this->option('name') ?: $this->ask('Name'));
        $password = (string) ($this->option('password') ?: $this->secret('Password'));

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password],
            ['email' => ['required', 'email'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'min:8']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            $user->forceFill([
                'name' => $name,
                'role' => 'superadmin',
                'is_admin' => true,
                'suspended_at' => null,
                'password' => Hash::make($password),
            ])->save();

            $this->info("Promoted existing user {$email} to superadmin.");

            return self::SUCCESS;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'superadmin',
            'is_admin' => true,
        ]);

        $this->info("Superadmin {$email} created.");

        return self::SUCCESS;
    }
}
