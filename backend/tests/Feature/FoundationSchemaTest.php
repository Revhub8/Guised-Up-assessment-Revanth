<?php

namespace Tests\Feature;

use App\Models\Interaction;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_one_schema_and_pgvector_extension_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'name', 'username', 'email', 'password', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('posts', [
            'id', 'author_id', 'text', 'image_url', 'authenticity_score',
            'embedding', 'embedding_model', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('interactions', [
            'id', 'user_id', 'post_id', 'type', 'created_at',
        ]));
        $this->assertTrue(Schema::hasTable('personal_access_tokens'));

        $extension = DB::selectOne("SELECT extname FROM pg_extension WHERE extname = 'vector'");
        $this->assertNotNull($extension);
    }

    public function test_seeders_create_realistic_foundation_records_and_relationships(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('posts', 10);
        $this->assertDatabaseCount('interactions', 20);

        $maya = User::query()->where('username', 'maya')->firstOrFail();
        $post = Post::query()->firstOrFail();
        $interaction = Interaction::query()->firstOrFail();

        $this->assertCount(5, $maya->posts);
        $this->assertTrue(Hash::check('password', $maya->password));
        $this->assertSame($post->author_id, $post->author->id);
        $this->assertSame($interaction->user_id, $interaction->user->id);
        $this->assertSame($interaction->post_id, $interaction->post->id);
    }
}
