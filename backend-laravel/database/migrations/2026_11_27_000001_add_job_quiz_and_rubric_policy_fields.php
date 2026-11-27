<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add job_id to quiz_questions so questions can be scoped per job vacancy
        if (Schema::hasTable('quiz_questions')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                if (!Schema::hasColumn('quiz_questions', 'job_id')) {
                    $table->foreignId('job_id')->nullable()->after('company_id')->constrained('job_postings')->nullOnDelete();
                }
            });
        }

        // 2. Add education requirements and custom scoring rubric weights to job_postings
        if (Schema::hasTable('job_postings')) {
            Schema::table('job_postings', function (Blueprint $table) {
                if (!Schema::hasColumn('job_postings', 'min_education')) {
                    $table->string('min_education')->default('bachelor')->after('experience_level');
                }
                if (!Schema::hasColumn('job_postings', 'weight_skills')) {
                    $table->unsignedTinyInteger('weight_skills')->default(35)->after('min_education');
                }
                if (!Schema::hasColumn('job_postings', 'weight_education')) {
                    $table->unsignedTinyInteger('weight_education')->default(25)->after('weight_skills');
                }
                if (!Schema::hasColumn('job_postings', 'weight_experience')) {
                    $table->unsignedTinyInteger('weight_experience')->default(20)->after('weight_education');
                }
                if (!Schema::hasColumn('job_postings', 'weight_quiz')) {
                    $table->unsignedTinyInteger('weight_quiz')->default(20)->after('weight_experience');
                }
                if (!Schema::hasColumn('job_postings', 'strict_education')) {
                    $table->boolean('strict_education')->default(true)->after('weight_quiz');
                }
            });
        }

        // 3. Add rubric scores and assigned quiz questions to applications
        if (Schema::hasTable('applications')) {
            Schema::table('applications', function (Blueprint $table) {
                if (!Schema::hasColumn('applications', 'education_score')) {
                    $table->float('education_score')->nullable()->after('skill_gap_score');
                }
                if (!Schema::hasColumn('applications', 'experience_score')) {
                    $table->float('experience_score')->nullable()->after('education_score');
                }
                if (!Schema::hasColumn('applications', 'candidate_education_level')) {
                    $table->string('candidate_education_level')->nullable()->after('experience_score');
                }
                if (!Schema::hasColumn('applications', 'education_match_status')) {
                    $table->string('education_match_status')->nullable()->after('candidate_education_level');
                }
                if (!Schema::hasColumn('applications', 'assigned_quiz_question_ids')) {
                    $table->json('assigned_quiz_question_ids')->nullable()->after('education_match_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quiz_questions') && Schema::hasColumn('quiz_questions', 'job_id')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                $table->dropForeign(['job_id']);
                $table->dropColumn('job_id');
            });
        }

        if (Schema::hasTable('job_postings')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $cols = ['min_education', 'weight_skills', 'weight_education', 'weight_experience', 'weight_quiz', 'strict_education'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('job_postings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('applications')) {
            Schema::table('applications', function (Blueprint $table) {
                $cols = ['education_score', 'experience_score', 'candidate_education_level', 'education_match_status', 'assigned_quiz_question_ids'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('applications', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
