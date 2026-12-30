<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class CreatorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'creator@flipplay.test'],
            [
                'name' => 'FlipPlay Creator',
                'password' => 'creator123',
                'role' => 'creator',
            ]
        );
    }
}
