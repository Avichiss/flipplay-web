<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CreatorSeeder::class);

        $users = collect([
            ['name' => 'Ram', 'email' => 'ram@flipplay.test'],
            ['name' => 'Sinta', 'email' => 'sinta@flipplay.test'],
        ])->map(fn ($u) => User::factory()->create(array_merge($u, ['role' => 'user'])));

        $media = Media::factory(10)->create();

        // Beberapa koleksi awal supaya GET /users/{id}/collection langsung ada isinya
        $users[0]->media()->attach($media->take(3)->pluck('id'));
        $users[1]->media()->attach($media->slice(2, 3)->pluck('id'));
    }
}
