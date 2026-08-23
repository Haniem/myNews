<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestampTz('blocked_at')->nullable()->index();
            $table->text('blocked_reason')->nullable();
        });

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();
            $table->unique(['city_id', 'slug']);
        });

        Schema::table('publications', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->after('city_id')->constrained()->nullOnDelete();
            $table->unsignedBigInteger('views_count')->default(0);
        });

        Schema::create('publication_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('viewer_key', 64);
            $table->timestampTz('last_viewed_at');
            $table->timestamps();
            $table->unique(['publication_id', 'viewer_key']);
        });

        Schema::create('comment_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });

        Schema::create('user_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('publication_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason');
            $table->string('status')->default('pending')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestamps();
            $table->unique(['reporter_id', 'reported_user_id', 'publication_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_reports');
        Schema::dropIfExists('comment_images');
        Schema::dropIfExists('publication_views');
        Schema::table('publications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn('views_count');
        });
        Schema::dropIfExists('districts');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['blocked_at', 'blocked_reason']));
    }
};
