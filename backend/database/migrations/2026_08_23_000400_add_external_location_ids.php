<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('regions', fn (Blueprint $table) => $table->string('external_id')->nullable()->unique());
        Schema::table('cities', fn (Blueprint $table) => $table->string('external_id')->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('cities', fn (Blueprint $table) => $table->dropColumn('external_id'));
        Schema::table('regions', fn (Blueprint $table) => $table->dropColumn('external_id'));
    }
};
