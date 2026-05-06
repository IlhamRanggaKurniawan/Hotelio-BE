<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'admin',
            'email' => 'admin@gmail.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'phone' => '081111111111',
            'is_activate' => true,
        ]);

        foreach (range(1, 5) as $i) {
            User::create([
                'name' => "Owner $i",
                'email' => "owner$i@gmail.com",
                'password' => bcrypt('password'),
                'role' => 'owner',
                'phone' => '0822000000{$i}0',
                'is_activate' => true,
            ]);
        }

        User::factory()->count(20)->create();
    }
}
