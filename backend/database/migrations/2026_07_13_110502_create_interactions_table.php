<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->string('type', 20);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['post_id', 'type', 'created_at']);
            $table->index(['user_id', 'post_id', 'created_at']);
        });

        DB::statement(
            'ALTER TABLE interactions ADD CONSTRAINT interactions_type_check '
            ."CHECK (type IN ('view', 'reply', 'reaction'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('interactions');
    }
};
