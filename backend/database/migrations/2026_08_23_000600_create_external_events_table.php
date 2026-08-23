<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('external_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 40)->index();
            $table->string('external_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->nullable()->index();
            $table->string('venue')->nullable();
            $table->string('price')->nullable();
            $table->string('age_restriction', 20)->nullable();
            $table->string('image_url', 2000)->nullable();
            $table->string('external_url', 2000);
            $table->timestampTz('starts_at')->index();
            $table->timestampTz('ends_at')->nullable();
            $table->jsonb('dates')->nullable();
            $table->timestampTz('synced_at');
            $table->timestamps();
            $table->unique(['provider', 'external_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('external_events'); }
};
