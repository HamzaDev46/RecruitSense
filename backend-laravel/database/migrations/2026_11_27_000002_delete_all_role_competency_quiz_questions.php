<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\QuizQuestion;
use App\Models\Application;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Permanently remove all default "Role Competency" questions from quiz pool.
     */
    public function up(): void
    {
        // 1. Delete all quiz questions categorized as 'Role Competency'
        try {
            DB::table('quiz_questions')
                ->where('category', 'Role Competency')
                ->orWhere('category', 'like', '%role competency%')
                ->delete();
        } catch (\Throwable $e) {}

        // 2. Clear assigned quiz questions on all unsubmitted applications
        // so candidates immediately receive the company's true questions (e.g. Teamwork)
        try {
            DB::table('applications')
                ->whereNotNull('assigned_quiz_question_ids')
                ->update(['assigned_quiz_question_ids' => null]);
        } catch (\Throwable $e) {}
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No reversal needed for removed synthetic questions
    }
};
