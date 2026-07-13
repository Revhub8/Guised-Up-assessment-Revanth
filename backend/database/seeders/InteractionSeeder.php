<?php

namespace Database\Seeders;

use App\Models\Interaction;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class InteractionSeeder extends Seeder
{
    public function run(): void
    {
        $maya = User::query()->where('email', 'maya@guisedup.test')->firstOrFail();
        $arjun = User::query()->where('email', 'arjun@guisedup.test')->firstOrFail();

        $mayaPostIds = Post::query()->where('author_id', $maya->id)->orderBy('id')->pluck('id')->all();
        $arjunPostIds = Post::query()->where('author_id', $arjun->id)->orderBy('id')->pluck('id')->all();

        $events = [
            [$maya->id, $arjunPostIds[0], 'view'],
            [$maya->id, $arjunPostIds[0], 'reaction'],
            [$maya->id, $arjunPostIds[1], 'view'],
            [$maya->id, $arjunPostIds[1], 'reply'],
            [$maya->id, $arjunPostIds[2], 'view'],
            [$maya->id, $arjunPostIds[2], 'reaction'],
            [$maya->id, $arjunPostIds[3], 'view'],
            [$maya->id, $arjunPostIds[3], 'reply'],
            [$maya->id, $arjunPostIds[4], 'view'],
            [$maya->id, $arjunPostIds[4], 'reaction'],
            [$arjun->id, $mayaPostIds[0], 'view'],
            [$arjun->id, $mayaPostIds[0], 'reaction'],
            [$arjun->id, $mayaPostIds[1], 'view'],
            [$arjun->id, $mayaPostIds[1], 'reply'],
            [$arjun->id, $mayaPostIds[2], 'view'],
            [$arjun->id, $mayaPostIds[2], 'reaction'],
            [$arjun->id, $mayaPostIds[3], 'view'],
            [$arjun->id, $mayaPostIds[3], 'reply'],
            [$arjun->id, $mayaPostIds[4], 'view'],
            [$arjun->id, $mayaPostIds[4], 'reaction'],
        ];

        foreach ($events as $index => [$userId, $postId, $type]) {
            Interaction::query()->create([
                'user_id' => $userId,
                'post_id' => $postId,
                'type' => $type,
                'created_at' => now()->subMinutes(20 - $index),
            ]);
        }
    }
}
