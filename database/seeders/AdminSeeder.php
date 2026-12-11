<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = Str::random(12);

        User::firstOrNew(['email' => 'admin@tools.test'])
            ->forceFill(['name' => 'Admin', 'password' => $password, 'is_admin' => true])
            ->save();

        $this->command->info("Admin: admin@tools.test / {$password}");
    }
}
