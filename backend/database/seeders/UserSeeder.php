<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->create([
            'name' => 'Maya Sharma',
            'username' => 'maya',
            'email' => 'maya@guisedup.test',
            'password' => Hash::make('password'),
        ]);

        User::query()->create([
            'name' => 'Arjun Mehta',
            'username' => 'arjun',
            'email' => 'arjun@guisedup.test',
            'password' => Hash::make('password'),
        ]);
    }
}
