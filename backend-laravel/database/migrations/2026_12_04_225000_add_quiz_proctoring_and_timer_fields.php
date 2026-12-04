<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && !Schema::hasColumn('companies', 'quiz_time_limit_minutes')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->unsignedSmallInteger('quiz_time_limit_minutes')->default(10)->after('quiz_sample_size');
            });
        }

        if (Schema::hasTable('applications')) {
            Schema::table('applications', function (Blueprint $table) {
                if (!Schema::hasColumn('applications', 'quiz_started_at')) {
                    $table->timestamp('quiz_started_at')->nullable()->after('assigned_quiz_question_ids');
                }
                if (!Schema::hasColumn('applications', 'quiz_tab_switches')) {
                    $table->unsignedSmallInteger('quiz_tab_switches')->default(0)->after('quiz_started_at');
                }
                if (!Schema::hasColumn('applications', 'quiz_auto_submitted')) {
                    $table->boolean('quiz_auto_submitted')->default(false)->after('quiz_tab_switches');
                }
                if (!Schema::hasColumn('applications', 'quiz_proctoring_status')) {
                    $table->string('quiz_proctoring_status', 40)->nullable()->after('quiz_auto_submitted');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'quiz_time_limit_minutes')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('quiz_time_limit_minutes');
            });
        }

        if (Schema::hasTable('applications')) {
            Schema::table('applications', function (Blueprint $table) {
                $cols = array_filter([
                    'quiz_started_at',
                    'quiz_tab_switches',
                    'quiz_auto_submitted',
                    'quiz_proctoring_status',
                ], fn ($col) => Schema::hasColumn('applications', $col));

                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
