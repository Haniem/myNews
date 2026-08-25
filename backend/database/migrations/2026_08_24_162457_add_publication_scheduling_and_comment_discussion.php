<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->timestampTz('scheduled_at')->nullable()->index()->after('published_at');
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('publication_id')->constrained('comments')->cascadeOnDelete();
            $table->index(['publication_id', 'parent_id', 'created_at']);
        });

        Schema::create('comment_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['comment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_likes');
        Schema::table('comments', function (Blueprint $table) {
            $table->dropIndex(['publication_id', 'parent_id', 'created_at']);
            $table->dropConstrainedForeignId('parent_id');
        });
        Schema::table('publications', fn (Blueprint $table) => $table->dropColumn('scheduled_at'));
    }
};
