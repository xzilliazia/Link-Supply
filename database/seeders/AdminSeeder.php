<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');

        if (! is_string($email) || $email === '') {
            throw new RuntimeException('Set ADMIN_EMAIL before seeding the administrator.');
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $password = config('admin.password');

            if (! is_string($password) || $password === '') {
                throw new RuntimeException('Set ADMIN_PASSWORD before creating the configured admin account.');
            }

            $user = User::query()->create([
                'name' => 'Administrator',
                'email' => $email,
                'password' => $password,
            ]);
        }

        $user->is_admin = true;
        $user->save();

        User::query()
            ->where('is_admin', true)
            ->where('id', '!=', $user->getKey())
            ->update(['is_admin' => false]);
    }
}
