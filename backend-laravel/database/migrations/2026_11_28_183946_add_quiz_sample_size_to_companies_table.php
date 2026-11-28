<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                if (!Schema::hasColumn('companies', 'quiz_sample_size')) {
                    $table->unsignedTinyInteger('quiz_sample_size')->default(10)->after('notify_post_activity');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'quiz_sample_size')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('quiz_sample_size');
            });
        }
    }
};
