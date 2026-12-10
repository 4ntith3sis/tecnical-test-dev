<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class EnsureDevelopmentAdmin extends Command
{
    protected $signature = 'deskora:ensure-development-admin';
    protected $description = 'Create the default development admin only when its account is missing.';

    public function handle(): int
    {
        $email = env('DESKORA_ADMIN_EMAIL', 'admin@deskora.id');
        if (!User::where('email', $email)->exists()) {
            User::create([
                'name' => 'Deskora Admin',
                'email' => $email,
                'password' => Hash::make(env('DESKORA_ADMIN_PASSWORD', 'admin123')),
            ]);
        }

        return self::SUCCESS;
    }
}
