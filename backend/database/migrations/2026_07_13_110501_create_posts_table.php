<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('text');
            $table->text('image_url')->nullable();
            $table->float('authenticity_score')->default(0.5);
            $table->string('embedding_model', 100);
            $table->timestampsTz();

            $table->index(['created_at', 'id']);
            $table->index(['author_id', 'created_at']);
        });

        DB::statement('ALTER TABLE posts ADD COLUMN embedding vector(384) NOT NULL');
        DB::statement(
            'ALTER TABLE posts ADD CONSTRAINT posts_authenticity_score_check '
            .'CHECK (authenticity_score >= 0 AND authenticity_score <= 1)'
        );
        DB::statement(
            'CREATE INDEX posts_embedding_hnsw_index '
            .'ON posts USING hnsw (embedding vector_cosine_ops)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
