<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
            $table->text('bio')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('telegram', 100)->nullable();
            $table->string('website')->nullable();
        });

        Schema::create('region_user', function (Blueprint $table) {
            $table->foreignId('region_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['region_id', 'user_id']);
        });

        Schema::create('city_user', function (Blueprint $table) {
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['city_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('city_user');
        Schema::dropIfExists('region_user');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['avatar_path', 'bio', 'phone', 'telegram', 'website']));
    }
};
