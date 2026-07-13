<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $maya = User::query()->where('email', 'maya@guisedup.test')->firstOrFail();
        $arjun = User::query()->where('email', 'arjun@guisedup.test')->firstOrFail();

        $posts = [
            [$maya->id, 'I took the long route home and found a tiny library run from someone’s porch.', null, 0.88],
            [$maya->id, 'Tried making dosa without calling my mother. The pan won, but breakfast was still good.', null, 0.92],
            [$maya->id, 'A quiet evening walk after a difficult workday helped more than I expected.', null, 0.86],
            [$maya->id, 'The train was late, so three strangers shared tea and travel stories on the platform.', 'https://images.example.test/platform-tea.jpg', 0.84],
            [$maya->id, 'Learning to say I need help has been harder and more useful than learning any new tool.', null, 0.95],
            [$arjun->id, 'Our weekend football game ended 2–2, mostly because nobody agreed where the goalposts were.', 'https://images.example.test/park-football.jpg', 0.89],
            [$arjun->id, 'I missed my bus and discovered the best lemon soda stall near the old market.', null, 0.87],
            [$arjun->id, 'Spent the morning fixing my bicycle with a neighbour who remembered every road in the city.', 'https://images.example.test/bicycle-repair.jpg', 0.91],
            [$arjun->id, 'Today was messy: two failed ideas, one honest conversation, and a much clearer plan.', null, 0.94],
            [$arjun->id, 'Cooked too much khichdi, knocked on two doors, and accidentally organized dinner with the floor.', null, 0.93],
        ];

        foreach ($posts as $index => [$authorId, $text, $imageUrl, $authenticityScore]) {
            Post::query()->create([
                'author_id' => $authorId,
                'text' => $text,
                'image_url' => $imageUrl,
                'authenticity_score' => $authenticityScore,
                'embedding' => $this->embeddingFor($index + 1),
                'embedding_model' => 'seed-fixture-v1',
                'created_at' => now()->subHours(20 - $index),
                'updated_at' => now()->subHours(20 - $index),
            ]);
        }
    }

    private function embeddingFor(int $seed): string
    {
        $values = [];

        for ($dimension = 0; $dimension < 384; $dimension++) {
            $value = (($seed * 37 + $dimension * 17) % 1000) / 1000;
            $values[] = number_format($value, 6, '.', '');
        }

        return '['.implode(',', $values).']';
    }
}
