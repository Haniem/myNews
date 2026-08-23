<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('publications', function (Blueprint $table) { $table->text('body_html')->nullable()->after('body'); $table->string('cover_path')->nullable()->after('body_html'); });
        Schema::create('publication_attachments', function (Blueprint $table) { $table->id(); $table->foreignId('publication_id')->constrained()->cascadeOnDelete(); $table->string('path'); $table->string('original_name'); $table->string('mime_type', 150); $table->string('kind', 20)->index(); $table->unsignedBigInteger('size'); $table->timestamps(); });
    }
    public function down(): void { Schema::dropIfExists('publication_attachments'); Schema::table('publications', fn (Blueprint $table) => $table->dropColumn(['body_html', 'cover_path'])); }
};
