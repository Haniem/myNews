<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('user_reports', function (Blueprint $table) {
            $table->dropUnique(['reporter_id', 'reported_user_id', 'publication_id']);
            $table->foreignId('comment_id')->nullable()->after('publication_id')->constrained()->nullOnDelete();
            $table->string('source')->default('profile')->after('comment_id')->index();
        });
        DB::table('user_reports')->whereNotNull('publication_id')->update(['source' => 'publication']);

        Schema::create('user_warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('report_id')->nullable()->constrained('user_reports')->nullOnDelete();
            $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_warnings');
        Schema::table('user_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('comment_id');
            $table->dropColumn('source');
            $table->unique(['reporter_id', 'reported_user_id', 'publication_id']);
        });
    }
};
