<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JobPostingController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\ResumeController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\NetworkController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SavedJobController;
use App\Http\Controllers\Api\JobSeekerDashboardController;
use App\Http\Controllers\Api\RecommendedJobController;
use App\Http\Controllers\Api\JobAlertController;
use App\Http\Controllers\Api\ResumeInsightController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\AccountSettingsController;
use App\Http\Controllers\Api\GlobalSearchController;
use App\Http\Controllers\Api\ContentReportController;
use App\Http\Controllers\Api\CompanyDashboardController;
use App\Http\Controllers\Api\CompanyProfileController;
use App\Http\Controllers\Api\CandidateDiscoveryController;
use App\Http\Controllers\Api\AdminController;

Route::get('/health', function () {
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $tables = \Illuminate\Support\Facades\DB::select('SHOW TABLES');
        return response()->json([
            'status' => 'healthy',
            'database' => 'connected',
            'tables_count' => count($tables),
            'app_key' => !empty(config('app.key')),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'database_error',
            'error' => $e->getMessage(),
            'app_key' => !empty(config('app.key')),
        ], 500);
    }
});

Route::get('/migrate-run', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate --force');
        return response()->json([
            'status' => 'migrated',
            'output' => \Illuminate\Support\Facades\Artisan::output(),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
        ], 500);
    }
});

Route::get('/seed-bahria', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('recruitsense:seed-bahria');
        return response()->json([
            'status' => 'success',
            'message' => 'Bahria University (Islamabad Campus), 4 jobs (Lab Assistant, Multimedia Operator, Mali, Sweeper), and 33 verified candidate accounts with exact CV names and PDF files seeded successfully!',
            'company_login' => [
                'email' => 'hr.islamabad@bahria.edu.pk',
                'password' => 'Bahria@2026',
            ],
            'jobs' => [
                'Lab Assistant' => '6 applications with verified CVs',
                'Multimedia Operator' => '17 applications with verified CVs',
                'Mali' => '5 applications with verified CVs',
                'Sweeper' => '5 applications with verified CVs',
            ],
            'total_applications' => 33,
            'output' => \Illuminate\Support\Facades\Artisan::output(),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
});




Route::get('/test-mail-diagnostic', function (Request $request) {
    $email = $request->query('email', config('mail.from.address', 'hamzazahoor4556@gmail.com'));
    
    // Check direct network connectivity from server to Gmail ports
    $socket465 = @fsockopen('smtp.gmail.com', 465, $errno465, $errstr465, 4);
    $canConnect465 = is_resource($socket465);
    if ($canConnect465) { fclose($socket465); }

    $socket587 = @fsockopen('smtp.gmail.com', 587, $errno587, $errstr587, 4);
    $canConnect587 = is_resource($socket587);
    if ($canConnect587) { fclose($socket587); }

    // Dynamic config overrides from query if provided
    if ($request->has('port')) {
        config(['mail.mailers.smtp.port' => (int) $request->query('port')]);
    }
    if ($request->has('encryption')) {
        config(['mail.mailers.smtp.encryption' => $request->query('encryption')]);
    }

    try {
        $user = \App\Models\User::where('email', $email)->first();
        if (!$user) {
            $user = new \App\Models\User(['name' => 'Diagnostic Test User', 'email' => $email, 'role' => 'jobseeker']);
        }
        $verifyUrl = \App\Http\Controllers\Api\AuthController::generateVerificationUrl($user);

        // Test delivery via CloudEmailService (Brevo HTTPS -> Resend HTTPS -> SMTP Fallback)
        $sent = \App\Services\CloudEmailService::sendVerification($user, $verifyUrl);

        $brevoKey = config('services.brevo.key', env('BREVO_API_KEY'));
        $resendKey = config('services.resend.key', env('RESEND_API_KEY'));

        return response()->json([
            'status' => $sent ? 'success' : 'failed',
            'message' => $sent ? 'Email delivered successfully!' : 'Could not deliver email through any provider. Check laravel.log.',
            'sent_to' => $email,
            'verify_url' => $verifyUrl,
            'providers' => [
                'brevo_configured' => !empty($brevoKey),
                'resend_configured' => !empty($resendKey),
                'smtp_host' => config('mail.mailers.smtp.host'),
                'smtp_port' => config('mail.mailers.smtp.port'),
                'smtp_encryption' => config('mail.mailers.smtp.encryption'),
                'smtp_username' => config('mail.mailers.smtp.username'),
            ],
            'network_tests' => [
                'smtp_gmail_465' => $canConnect465 ? 'OPEN' : "BLOCKED ($errstr465)",
                'smtp_gmail_587' => $canConnect587 ? 'OPEN' : "BLOCKED ($errstr587)",
            ]
        ], $sent ? 200 : 500);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'mailer' => config('mail.default'),
            'network_tests' => [
                'smtp_gmail_465' => $canConnect465 ? 'OPEN' : "BLOCKED ($errstr465)",
                'smtp_gmail_587' => $canConnect587 ? 'OPEN' : "BLOCKED ($errstr587)",
            ]
        ], 500);
    }
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
Route::post('/resend-verification', [AuthController::class, 'resendVerification']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/auth/google', [AuthController::class, 'googleAuth']);

// Public job routes — job seekers can browse without login
Route::get('/jobs', [JobPostingController::class, 'index']);
Route::get('/jobs/{id}', [JobPostingController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/dashboard/jobseeker', [JobSeekerDashboardController::class, 'summary']);
    Route::get('/dashboard/company', [CompanyDashboardController::class, 'summary']);
    Route::get('/company/activity-log', [CompanyDashboardController::class, 'activityLog']);
    Route::get('/company/profile', [CompanyProfileController::class, 'show']);
    Route::post('/company/profile', [CompanyProfileController::class, 'update']);
    Route::get('/company/candidates', [CandidateDiscoveryController::class, 'index']);
    Route::get('/search/global', [GlobalSearchController::class, 'index']);
    Route::post('/reports', [ContentReportController::class, 'store']);
    Route::get('/settings', [AccountSettingsController::class, 'show']);
    Route::put('/settings/account', [AccountSettingsController::class, 'updateAccount']);
    Route::put('/settings/password', [AccountSettingsController::class, 'updatePassword']);
    Route::put('/settings/preferences', [AccountSettingsController::class, 'updatePreferences']);
    Route::delete('/settings/account', [AccountSettingsController::class, 'destroyAccount']);
    Route::get('/blocks', [AccountSettingsController::class, 'blockedUsers']);
    Route::post('/blocks/{user}', [AccountSettingsController::class, 'blockUser']);
    Route::delete('/blocks/{user}', [AccountSettingsController::class, 'unblockUser']);

    // Job seeker profile routes
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/profile/viewers', [ProfileController::class, 'viewers']);
    Route::get('/profiles/{user}', [ProfileController::class, 'showByUser']);
    Route::get('/profiles/{user}/posts', [PostController::class, 'userPosts']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/reminder-email', [ProfileController::class, 'sendProfileReminderEmail']);
    Route::post('/profile/experiences', [ProfileController::class, 'storeExperience']);
    Route::put('/profile/experiences/{experience}', [ProfileController::class, 'updateExperience']);
    Route::delete('/profile/experiences/{experience}', [ProfileController::class, 'destroyExperience']);

    // Network routes
    Route::get('/network/summary', [NetworkController::class, 'summary']);
    Route::get('/network/suggestions', [NetworkController::class, 'suggestions']);
    Route::get('/network/search', [NetworkController::class, 'search']);
    Route::get('/network/invitations', [NetworkController::class, 'invitations']);
    Route::get('/network/connections', [NetworkController::class, 'connections']);
    Route::get('/network/status/{user}', [NetworkController::class, 'status']);
    Route::post('/network/connect/{user}', [NetworkController::class, 'connect']);
    Route::post('/network/accept/{connection}', [NetworkController::class, 'accept']);
    Route::post('/network/reject/{connection}', [NetworkController::class, 'reject']);
    Route::delete('/network/remove/{connection}', [NetworkController::class, 'remove']);

    // Saved job routes
    Route::get('/saved-jobs', [SavedJobController::class, 'index']);
    Route::post('/saved-jobs/{job}', [SavedJobController::class, 'store']);
    Route::delete('/saved-jobs/{job}', [SavedJobController::class, 'destroy']);

    // Recommended job routes
    Route::get('/recommended-jobs', [RecommendedJobController::class, 'index']);
    Route::post('/recommended-jobs/email', [RecommendedJobController::class, 'sendEmail']);

    // Job alert routes
    Route::get('/job-alerts', [JobAlertController::class, 'index']);
    Route::post('/job-alerts', [JobAlertController::class, 'store']);
    Route::put('/job-alerts/{jobAlert}', [JobAlertController::class, 'update']);
    Route::delete('/job-alerts/{jobAlert}', [JobAlertController::class, 'destroy']);

    // Notification routes
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::delete('/notifications', [NotificationController::class, 'clearAll']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

    // Messaging routes
    Route::get('/messages/conversations', [MessageController::class, 'conversations']);
    Route::get('/messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::post('/messages/start/{user}', [MessageController::class, 'start']);
    Route::get('/messages/conversations/{conversation}', [MessageController::class, 'show']);
    Route::post('/messages/conversations/{conversation}', [MessageController::class, 'store']);
    Route::put('/messages/{message}', [MessageController::class, 'update']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);

    // Social feed routes
    Route::get('/posts/feed', [PostController::class, 'feed']);
    Route::get('/posts/{post}', [PostController::class, 'show']);
    Route::post('/posts', [PostController::class, 'store']);
    Route::put('/posts/{post}', [PostController::class, 'update']);
    Route::delete('/posts/{post}', [PostController::class, 'destroy']);
    Route::post('/posts/{post}/repost', [PostController::class, 'repost']);
    Route::delete('/posts/{post}/repost', [PostController::class, 'unrepost']);
    Route::post('/posts/{post}/like', [PostController::class, 'like']);
    Route::delete('/posts/{post}/like', [PostController::class, 'unlike']);
    Route::post('/posts/{post}/comments', [PostController::class, 'comment']);
    Route::put('/post-comments/{comment}', [PostController::class, 'updateComment']);
    Route::delete('/post-comments/{comment}', [PostController::class, 'deleteComment']);

    // Company job routes
    Route::get('/my-jobs', [JobPostingController::class, 'myJobs']);
    Route::post('/jobs', [JobPostingController::class, 'store']);
    Route::put('/jobs/{id}', [JobPostingController::class, 'update']);
    Route::delete('/jobs/{id}', [JobPostingController::class, 'destroy']);

    // Application routes
    Route::post('/jobs/{jobId}/apply', [ApplicationController::class, 'apply']);
    Route::get('/my-applications', [ApplicationController::class, 'myApplications']);
    Route::get('/company/applicants', [ApplicationController::class, 'companyApplicants']);
    Route::get('/jobs/{jobId}/applicants', [ApplicationController::class, 'jobApplicants']);
    Route::get('/applications/{application}/resume', [ApplicationController::class, 'resume']);
    Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw']);
    Route::post('/applications/{application}/interview', [ApplicationController::class, 'scheduleInterview']);
    Route::put('/applications/{application}/status', [ApplicationController::class, 'updateStatus']);
    Route::put('/applications/{application}/review', [ApplicationController::class, 'saveCompanyReview']);
    Route::put('/applications/{application}/interview-feedback', [ApplicationController::class, 'saveInterviewFeedback']);
    Route::post('/applications/{application}/ask-ai', [ApplicationController::class, 'askAI']);
    Route::post('/applications/{applicationId}/shortlist', [ApplicationController::class, 'shortlist']);
    Route::post('/applications/{applicationId}/reject', [ApplicationController::class, 'reject']);

    // Resume routes
    Route::post('/resume/upload', [ResumeController::class, 'upload']);
    Route::post('/resume/sync', [ResumeController::class, 'reparse']);
    Route::get('/my-resume', [ResumeController::class, 'myResume']);
    Route::get('/resume/preview', [ResumeController::class, 'preview']);
    Route::get('/resume-insights', [ResumeInsightController::class, 'show']);
    Route::delete('/resume', [ResumeController::class, 'destroy']);
    
    // Quiz routes — Company manages questions & settings
    Route::post('/quiz-questions', [QuizController::class, 'store']);
    Route::post('/quiz-questions/generate', [QuizController::class, 'generate']);
    Route::get('/my-quiz-questions', [QuizController::class, 'myQuestions']);
    Route::get('/company/quiz-settings', [QuizController::class, 'getQuizSettings']);
    Route::post('/company/quiz-settings', [QuizController::class, 'updateQuizSettings']);
    Route::delete('/quiz-questions/bulk/delete-all', [QuizController::class, 'deleteAll']);
    Route::put('/quiz-questions/{id}', [QuizController::class, 'update']);
    Route::delete('/quiz-questions/{id}', [QuizController::class, 'destroy']);

    // Quiz routes — Job Seeker takes quiz (per-application & randomized)
    Route::get('/applications/{applicationId}/quiz-questions', [QuizController::class, 'getQuestionsForApplication']);
    Route::get('/companies/{companyId}/quiz-questions', [QuizController::class, 'getQuestionsForCompany']);
    Route::post('/applications/{applicationId}/submit-quiz', [QuizController::class, 'submitAnswers']);


     // Admin routes
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard']);
    Route::get('/admin/analytics', [AdminController::class, 'analytics']);
    Route::get('/admin/activity-log', [AdminController::class, 'activityLog']);
    Route::post('/admin/broadcast', [AdminController::class, 'broadcast']);
    Route::get('/admin/settings', [AdminController::class, 'getSettings']);
    Route::put('/admin/settings', [AdminController::class, 'updateSettings']);
    Route::get('/admin/users', [AdminController::class, 'getUsers']);
    Route::get('/admin/companies', [AdminController::class, 'getCompanies']);
    Route::get('/admin/jobs', [AdminController::class, 'getJobs']);
    Route::get('/admin/applications', [AdminController::class, 'getApplications']);
    Route::put('/admin/users/{id}/status', [AdminController::class, 'updateUserStatus']);
    Route::put('/admin/companies/{id}/status', [AdminController::class, 'updateCompanyStatus']);
    Route::put('/admin/jobs/{id}/status', [AdminController::class, 'updateJobStatus']);
    Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser']);
    Route::delete('/admin/companies/{id}', [AdminController::class, 'deleteCompany']);
    Route::delete('/admin/jobs/{id}', [AdminController::class, 'deleteJob']);
});

