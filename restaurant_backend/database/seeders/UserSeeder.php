<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        $user = User::create([
            'email' => 'demo@restaurant.com',
            'password' => Hash::make('password123'),
        ]);

        // Crée le profil avec le nom
        $user->profile()->create([
            'name' => 'Demo User',
            'phone' => '0600000000',
            'address' => '123 Rue du Restaurant, Rabat',
            'avatar' => null
        ]);
    }
}
