<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $configuredPassword = config('library.admin.password');
        $password = $configuredPassword ?: Str::password(32);
        $email = config('library.admin.email');
        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;
        $user->name = config('library.admin.name');
        $user->role = 'admin';

        if ($isNew) {
            $user->password = $password;
        }

        $user->save();

        if ($isNew && ! $configuredPassword) {
            $this->command?->info("Admin account created: {$user->email}");
            $this->command?->info("Generated admin password: {$password}");
        }
    }
}
