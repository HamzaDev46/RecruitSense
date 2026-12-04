<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\ShortlistMail;
use App\Models\AppNotification;
use App\Models\QuizQuestion;
use App\Models\QuizResponse;
use App\Models\Application;
use App\Services\AIService;
use App\Services\QuizQuestionBank;
use App\Support\UserCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class QuizController extends Controller
{
    public function __construct(private AIService $aiService)
    {
    }

    /**
     * Company adds a new quiz question
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'company') {
            return response()->json(['message' => 'Only companies can add quiz questions'], 403);
        }

        $validator = Validator::make($request->all(), [
            'job_id'         => 'nullable|exists:job_postings,id',
            'category'       => 'required|string|max:255',
            'question_text'  => 'required|string',
            'options'        => 'required|array|min:2',
            'correct_answer' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $payload = $this->validatedQuestionPayload($validated);

        if (isset($payload['error'])) {
            return response()->json(['message' => $payload['error']], 422);
        }

        $jobId = !empty($validated['job_id']) ? (int) $validated['job_id'] : null;
        if ($jobId) {
            $ownsJob = \App\Models\JobPosting::where('company_id', $user->company->id)->where('id', $jobId)->exists();
            if (!$ownsJob) {
                return response()->json(['message' => 'Unauthorized for this job posting'], 403);
            }
        }

        $question = QuizQuestion::create([
            'company_id'     => $user->company->id,
            'job_id'         => $jobId,
            'category'       => $payload['category'],
            'question_text'  => $payload['question_text'],
            'options'        => $payload['options'],
            'correct_answer' => $payload['correct_answer'],
        ]);

        $question->load(['jobPosting:id,title'])->loadCount('responses');

        return response()->json([
            'message'  => 'Quiz question added successfully',
            'question' => $question,
        ], 201);
    }

    /**
     * Company views all its own quiz questions (optionally filtered by job_id)
     */
    public function myQuestions(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'company') {
            return response()->json(['message' => 'Only companies can access this'], 403);
        }

        $query = QuizQuestion::where('company_id', $user->company->id)
            ->with('jobPosting:id,title');

        if ($request->filled('job_id')) {
            if ($request->job_id === 'general') {
                $query->whereNull('job_id');
            } else {
                $query->where('job_id', (int) $request->job_id);
            }
        }

        $questions = $query->withCount('responses')
            ->orderBy('category')
            ->latest()
            ->get();

        return response()->json($questions);
    }

    /**
     * Company generates a batch of quiz questions in one click, tailored per Job.
     */
    public function generate(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'company') {
            return response()->json(['message' => 'Only companies can generate quiz questions'], 403);
        }

        $validator = Validator::make($request->all(), [
            'job_id'   => 'nullable|exists:job_postings,id',
            'category' => 'required|string|max:255',
            'count'    => 'nullable|integer|min:1|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $category = trim($validated['category']);
        $count = (int) ($validated['count'] ?? 5);

        $jobId = !empty($validated['job_id']) ? (int) $validated['job_id'] : null;
        $jobTitle = null;
        $requiredSkills = null;

        if ($jobId) {
            $job = \App\Models\JobPosting::where('company_id', $user->company->id)->findOrFail($jobId);
            $jobTitle = $job->title;
            $requiredSkills = $job->required_skills;
        }

        $source = 'fallback';
        $bank = [];
        $aiResult = $this->aiService->generateQuiz($category, $count, $jobTitle, $requiredSkills);

        if (!isset($aiResult['error']) && !empty($aiResult['questions']) && is_array($aiResult['questions'])) {
            $bank = $this->normalizeGeneratedQuestions($aiResult['questions'], $category);
            $source = $aiResult['source'] ?? 'openai';
        }

        // If AI returned fewer questions than requested (or failed), enrich from comprehensive Question Bank
        if (count($bank) < $count) {
            $fallbackQuestions = QuizQuestionBank::getQuestions($category, $count + 10, $jobTitle);
            $bank = array_merge($bank, $fallbackQuestions);
        }

        $existingTextsQuery = QuizQuestion::where('company_id', $user->company->id)
            ->where('category', $category);

        if ($jobId) {
            $existingTextsQuery->where('job_id', $jobId);
        } else {
            $existingTextsQuery->whereNull('job_id');
        }

        $existingTexts = $existingTextsQuery
            ->pluck('question_text')
            ->map(fn ($text) => mb_strtolower(trim($text)))
            ->all();

        // Filter out any duplicates that already exist in company questions
        $availableQuestions = collect($bank)
            ->reject(fn ($question) => in_array(mb_strtolower(trim($question['question_text'])), $existingTexts, true))
            ->values();

        // If still fewer than requested count, generate dynamic variations so company ALWAYS gets exact requested count
        if ($availableQuestions->count() < $count) {
            $needed = $count - $availableQuestions->count();
            $dynamicExtra = QuizQuestionBank::generateDynamicCategoryBank($category, $needed + 15);
            foreach ($dynamicExtra as $extraQ) {
                $extraText = mb_strtolower(trim($extraQ['question_text']));
                if (!in_array($extraText, $existingTexts, true) && !$availableQuestions->contains(fn($q) => mb_strtolower(trim($q['question_text'])) === $extraText)) {
                    $availableQuestions->push($extraQ);
                }
                if ($availableQuestions->count() >= $count) {
                    break;
                }
            }
        }

        $created = $availableQuestions
            ->take($count)
            ->map(function ($question) use ($user, $category, $jobId) {
                $createdQuestion = QuizQuestion::create([
                    'company_id'     => $user->company->id,
                    'job_id'         => $jobId,
                    'category'       => $category,
                    'question_text'  => $question['question_text'],
                    'options'        => $question['options'],
                    'correct_answer' => $question['correct_answer'],
                ]);

                return $createdQuestion->load(['jobPosting:id,title'])->loadCount('responses');
            })
            ->values();

        if ($created->isEmpty()) {
            return response()->json([
                'message' => $source === 'fallback'
                    ? 'No new fallback questions generated. Add an OpenAI key for fresh AI questions, or delete duplicates first.'
                    : 'No new questions generated. Similar questions already exist in this category.',
                'questions' => [],
                'source' => $source,
            ], 409);
        }

        return response()->json([
            'message' => $created->count() . ($source === 'openai' ? ' AI quiz questions generated' : ' assessment quiz questions generated'),
            'questions' => $created,
            'source' => $source,
        ], 201);
    }

    /**
     * Company updates a quiz question
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();
        $question = QuizQuestion::findOrFail($id);

        if ($user->role !== 'company' || $question->company_id !== $user->company->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'category'       => 'sometimes|string|max:255',
            'question_text'  => 'sometimes|string',
            'options'        => 'sometimes|array|min:2',
            'correct_answer' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $payload = $this->validatedQuestionPayload($validator->validated(), $question);

        if (isset($payload['error'])) {
            return response()->json(['message' => $payload['error']], 422);
        }

        $question->update($payload);
        $question->loadCount('responses');

        return response()->json([
            'message'  => 'Quiz question updated successfully',
            'question' => $question,
        ]);
    }

    /**
     * Company deletes a quiz question
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $question = QuizQuestion::findOrFail($id);

        if ($user->role !== 'company' || $question->company_id !== $user->company->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $question->delete();

        return response()->json(['message' => 'Quiz question deleted successfully']);
    }

    /**
     * Company deletes all quiz questions (or filtered by category / job).
     */
    public function deleteAll(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'company' || !$user->company) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $companyId = $user->company->id;
        $category = $request->input('category');
        $jobId = $request->input('job_id');

        $query = QuizQuestion::where('company_id', $companyId);

        if (!empty($category) && $category !== 'all') {
            $query->where('category', $category);
        }

        if ($jobId !== null && $jobId !== 'all' && $jobId !== '') {
            if ($jobId === 'general') {
                $query->whereNull('job_id');
            } else {
                $query->where('job_id', (int) $jobId);
            }
        }

        $count = $query->count();
        $query->delete();

        return response()->json([
            'message' => "Successfully deleted {$count} quiz question" . ($count === 1 ? '' : 's'),
            'deleted_count' => $count,
        ]);
    }

    /**
     * Get company's quiz assessment settings (e.g. sample size per applicant)
     */
    public function getQuizSettings(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'company' || !$user->company) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $sampleSize = 10;
        $timeLimitMinutes = 10;
        try {
            if (isset($user->company->quiz_sample_size) && (int) $user->company->quiz_sample_size > 0) {
                $sampleSize = (int) $user->company->quiz_sample_size;
            }
            if (isset($user->company->quiz_time_limit_minutes) && (int) $user->company->quiz_time_limit_minutes > 0) {
                $timeLimitMinutes = (int) $user->company->quiz_time_limit_minutes;
            }
        } catch (\Throwable $e) {
            $sampleSize = 10;
            $timeLimitMinutes = 10;
        }

        return response()->json([
            'quiz_sample_size' => $sampleSize,
            'quiz_time_limit_minutes' => $timeLimitMinutes,
        ]);
    }

    /**
     * Update company's quiz assessment settings
     */
    public function updateQuizSettings(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'company' || !$user->company) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'quiz_sample_size' => 'sometimes|integer|min:3|max:50',
            'quiz_time_limit_minutes' => 'sometimes|integer|min:1|max:120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $company = $user->company;
        $size = (int) ($request->has('quiz_sample_size') ? $request->input('quiz_sample_size') : ($company->quiz_sample_size ?? 10));
        $timeLimit = (int) ($request->has('quiz_time_limit_minutes') ? $request->input('quiz_time_limit_minutes') : ($company->quiz_time_limit_minutes ?? 10));

        try {
            if ($request->has('quiz_sample_size')) {
                $company->quiz_sample_size = $size;
            }
            if ($request->has('quiz_time_limit_minutes')) {
                $company->quiz_time_limit_minutes = $timeLimit;
            }
            $company->save();
        } catch (\Throwable $e) {
            // In case database migration not yet run on live DB, avoid crashing
        }

        return response()->json([
            'message' => 'Quiz assessment settings updated',
            'quiz_sample_size' => $size,
            'quiz_time_limit_minutes' => $timeLimit,
        ]);
    }

    /**
     * Job seeker fetches quiz questions tailored specifically for their application/job vacancy.
     * Guarantees role-specific questions AND randomized question variations between candidates!
     */
    public function getQuestionsForApplication(Request $request, $applicationId)
    {
        $user = $request->user();

        if ($user->role !== 'jobseeker') {
            return response()->json(['message' => 'Only job seekers can access this'], 403);
        }

        $application = Application::with('jobPosting.company')->findOrFail($applicationId);

        if ($application->job_seeker_id !== $user->jobSeeker->id) {
            return response()->json(['message' => 'Unauthorized for this application'], 403);
        }

        if ($application->quizResponses()->exists() || !empty($application->quiz_proctoring_status) || !empty($application->quiz_auto_submitted)) {
            return response()->json(['message' => 'Quiz already submitted for this application'], 409);
        }

        $job = $application->jobPosting;
        $companyId = $job->company_id;

        // Permanently purge any default/auto-generated 'Role Competency' questions across the system
        QuizQuestion::where('category', 'Role Competency')
            ->orWhere('category', 'like', '%role competency%')
            ->delete();

        // 1. Fetch questions specifically configured for this Job
        $pool = QuizQuestion::where('job_id', $job->id)->get();

        // Fallback to company's general question bank if job has no questions
        if ($pool->isEmpty()) {
            $pool = QuizQuestion::where('company_id', $companyId)->whereNull('job_id')->get();
        }

        // ONLY if completely empty (0 questions exist anywhere), auto-generate 10 of Communication
        if ($pool->isEmpty()) {
            $this->autoGenerateQuestionsForJob($job, 10);
            $pool = QuizQuestion::where('job_id', $job->id)->get();
        }

        // Determine configured quiz length (sample size) for candidates (defaults to 10)
        $configuredSize = 10;
        try {
            if (isset($job->company->quiz_sample_size) && (int) $job->company->quiz_sample_size > 0) {
                $configuredSize = (int) $job->company->quiz_sample_size;
            }
        } catch (\Throwable $e) {
            $configuredSize = 10;
        }

        $takeCount = min($pool->count(), $configuredSize);

        // 2. Resolve questions for this candidate session
        $assignedIds = $application->assigned_quiz_question_ids;
        $validPoolIds = $pool->pluck('id')->all();

        // Check if assigned IDs exist, are all valid members of current pool, and match desired question count
        $hasStaleOrMismatch = empty($assignedIds) ||
            !is_array($assignedIds) ||
            count(array_diff($assignedIds, $validPoolIds)) > 0 ||
            count($assignedIds) === 0 ||
            count($assignedIds) !== $takeCount;

        if ($hasStaleOrMismatch) {
            // Balanced sampling: if company has multiple categories, ensure questions from all categories are included
            $byCategory = $pool->groupBy('category');
            if ($byCategory->count() > 1) {
                $selected = collect();
                $shuffledGroups = $byCategory->map(fn($group) => $group->shuffle());

                while ($selected->count() < $takeCount) {
                    $addedAny = false;
                    foreach ($shuffledGroups as $cat => $group) {
                        if ($selected->count() >= $takeCount) {
                            break;
                        }
                        $q = $group->shift();
                        if ($q) {
                            $selected->push($q);
                            $addedAny = true;
                        }
                    }
                    if (!$addedAny) {
                        break;
                    }
                }
                $selected = $selected->shuffle();
            } else {
                $selected = $pool->shuffle()->take($takeCount);
            }

            $application->assigned_quiz_question_ids = $selected->pluck('id')->values()->all();
            $application->save();

            $questions = $selected;
        } else {
            $questions = QuizQuestion::whereIn('id', $assignedIds)->get();
        }

        $formatted = $questions->map(function ($q) {
            $options = is_array($q->options) ? $q->options : [];
            // Shuffle options per candidate session to prevent answer letter copying
            shuffle($options);

            return [
                'id'            => $q->id,
                'job_id'        => $q->job_id,
                'category'      => $q->category,
                'question_text' => $q->question_text,
                'options'       => $options,
                // correct_answer hidden
            ];
        });

        // Record server-side quiz start timestamp & calculate remaining timer seconds
        $timeLimitMinutes = 10;
        try {
            if (isset($job->company->quiz_time_limit_minutes) && (int) $job->company->quiz_time_limit_minutes > 0) {
                $timeLimitMinutes = (int) $job->company->quiz_time_limit_minutes;
            }
        } catch (\Throwable $e) {
            $timeLimitMinutes = 10;
        }
        $timeLimitSeconds = $timeLimitMinutes * 60;
        $remainingSeconds = $timeLimitSeconds;
        $startedAtIso = null;
        $existingTabSwitches = 0;

        try {
            if (\Illuminate\Support\Facades\Schema::hasColumn('applications', 'quiz_started_at')) {
                if (empty($application->quiz_started_at)) {
                    $application->quiz_started_at = now();
                    $application->save();
                }
                $elapsed = max(0, (int) $application->quiz_started_at->diffInSeconds(now(), false));
                $remainingSeconds = max(0, $timeLimitSeconds - $elapsed);
                $startedAtIso = $application->quiz_started_at->toIso8601String();
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('applications', 'quiz_tab_switches')) {
                $existingTabSwitches = (int) ($application->quiz_tab_switches ?? 0);
            }
        } catch (\Throwable $e) {
            // Graceful fallback if migration not yet executed
        }

        return response()->json([
            'questions' => $formatted,
            'time_limit_seconds' => $timeLimitSeconds,
            'remaining_seconds' => $remainingSeconds,
            'started_at' => $startedAtIso,
            'max_tab_switches' => 1,
            'tab_switches' => $existingTabSwitches,
        ]);
    }

    /**
     * Record a proctoring event (tab switch / new tab / focus loss) during active quiz.
     */
    public function recordProctorEvent(Request $request, $applicationId)
    {
        $user = $request->user();

        if ($user->role !== 'jobseeker') {
            return response()->json(['message' => 'Only job seekers can access this'], 403);
        }

        $application = Application::findOrFail($applicationId);

        if ($application->job_seeker_id !== $user->jobSeeker->id) {
            return response()->json(['message' => 'Unauthorized for this application'], 403);
        }

        if ($application->quizResponses()->exists() || !empty($application->quiz_proctoring_status) || !empty($application->quiz_auto_submitted)) {
            return response()->json([
                'tab_switches' => (int) ($application->quiz_tab_switches ?? 0),
                'max_tab_switches' => 1,
                'already_submitted' => true,
            ]);
        }

        $tabSwitches = 1;
        try {
            if (\Illuminate\Support\Facades\Schema::hasColumn('applications', 'quiz_tab_switches')) {
                $application->quiz_tab_switches = ((int) ($application->quiz_tab_switches ?? 0)) + 1;
                $application->save();
                $tabSwitches = (int) $application->quiz_tab_switches;
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }

        return response()->json([
            'tab_switches' => $tabSwitches,
            'max_tab_switches' => 1,
            'should_auto_submit' => $tabSwitches >= 1,
        ]);
    }

    /**
     * Auto-generate questions tailored specifically for a Job Posting vacancy.
     */
    public function autoGenerateQuestionsForJob(\App\Models\JobPosting $job, int $count = 10): void
    {
        try {
            $category = 'Communication';
            $aiResult = $this->aiService->generateQuiz($category, $count, $job->title, $job->required_skills);

            if (!isset($aiResult['error']) && !empty($aiResult['questions']) && is_array($aiResult['questions'])) {
                $bank = $this->normalizeGeneratedQuestions($aiResult['questions'], $category);
            } else {
                $bank = $this->generatedQuestionBank($category);
            }

            if (empty($bank)) {
                $bank = $this->generatedQuestionBank($category);
            }

            $existingTexts = QuizQuestion::where('job_id', $job->id)
                ->pluck('question_text')
                ->map(fn ($text) => mb_strtolower(trim($text)))
                ->all();

            collect($bank)
                ->reject(fn ($q) => in_array(mb_strtolower(trim($q['question_text'])), $existingTexts, true))
                ->take($count)
                ->each(function ($q) use ($job, $category) {
                    QuizQuestion::create([
                        'company_id'     => $job->company_id,
                        'job_id'         => $job->id,
                        'category'       => $q['category'] ?? $category,
                        'question_text'  => $q['question_text'],
                        'options'        => $q['options'],
                        'correct_answer' => $q['correct_answer'],
                    ]);
                });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Auto-generation of quiz questions for Job {$job->id} failed: " . $e->getMessage());
        }
    }

    /**
     * Job seeker fetches quiz questions for a specific company
     */
    public function getQuestionsForCompany(Request $request, $companyId)
    {
        $user = $request->user();

        if ($user->role !== 'jobseeker') {
            return response()->json(['message' => 'Only job seekers can access this'], 403);
        }

        $questions = QuizQuestion::where('company_id', $companyId)->get();

        // If company has no quiz questions in its bank yet, automatically generate questions
        if ($questions->isEmpty()) {
            $this->autoGenerateQuestionsForCompany((int) $companyId);
            $questions = QuizQuestion::where('company_id', $companyId)->get();
        }

        $formatted = $questions->map(function ($q) {
            return [
                'id'            => $q->id,
                'category'      => $q->category,
                'question_text' => $q->question_text,
                'options'       => $q->options,
                // correct_answer hidden
            ];
        });

        return response()->json($formatted);
    }

    /**
     * Auto-generate questions for a company if question bank is empty or needs populating.
     */
    public function autoGenerateQuestionsForCompany(int $companyId, string $category = 'Communication', int $count = 5, ?string $jobTitle = null, ?string $requiredSkills = null): void
    {
        try {
            $aiResult = $this->aiService->generateQuiz($category, $count, $jobTitle, $requiredSkills);

            if (!isset($aiResult['error']) && !empty($aiResult['questions']) && is_array($aiResult['questions'])) {
                $bank = $this->normalizeGeneratedQuestions($aiResult['questions'], $category);
            } else {
                $bank = $this->generatedQuestionBank($category);
            }

            if (empty($bank)) {
                $bank = $this->generatedQuestionBank($category);
            }

            $existingTexts = QuizQuestion::where('company_id', $companyId)
                ->where('category', $category)
                ->pluck('question_text')
                ->map(fn ($text) => mb_strtolower(trim($text)))
                ->all();

            collect($bank)
                ->reject(fn ($question) => in_array(mb_strtolower(trim($question['question_text'])), $existingTexts, true))
                ->take($count)
                ->each(function ($question) use ($companyId, $category) {
                    QuizQuestion::create([
                        'company_id'    => $companyId,
                        'category'      => $category,
                        'question_text' => $question['question_text'],
                        'options'       => $question['options'],
                        'correct_answer'=> $question['correct_answer'],
                    ]);
                });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Auto-generation of quiz questions for company {$companyId} failed: " . $e->getMessage());
        }
    }

    private function validatedQuestionPayload(array $data, ?QuizQuestion $question = null): array
    {
        $payload = $data;

        $options = array_key_exists('options', $data)
            ? $data['options']
            : ($question?->options ?? []);

        $options = collect($options)
            ->map(fn ($option) => trim((string) $option))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (count($options) < 2) {
            return ['error' => 'Add at least two answer options'];
        }

        $correctAnswer = array_key_exists('correct_answer', $data)
            ? trim((string) $data['correct_answer'])
            : trim((string) ($question?->correct_answer ?? ''));

        if (!in_array($correctAnswer, $options, true)) {
            return ['error' => 'Correct answer must match one of the options'];
        }

        $payload['options'] = $options;
        $payload['correct_answer'] = $correctAnswer;

        return $payload;
    }

    private function normalizeGeneratedQuestions(array $questions, string $fallbackCategory): array
    {
        return collect($questions)
            ->map(function ($question) use ($fallbackCategory) {
                $payload = [
                    'category' => trim((string) ($question['category'] ?? $fallbackCategory)),
                    'question_text' => trim((string) ($question['question_text'] ?? '')),
                    'options' => $question['options'] ?? [],
                    'correct_answer' => trim((string) ($question['correct_answer'] ?? '')),
                ];

                $validated = $this->validatedQuestionPayload($payload);

                if (isset($validated['error']) || $validated['question_text'] === '') {
                    return null;
                }

                return $validated;
            })
            ->filter()
            ->unique(fn ($question) => mb_strtolower($question['question_text']))
            ->values()
            ->all();
    }

    private function generatedQuestionBank(string $category): array
    {
        return QuizQuestionBank::getQuestions($category, 35);
    }

    private function genericQuestionBank(string $category): array
    {
        return QuizQuestionBank::generateDynamicCategoryBank($category, 35);
    }

    /**
     * Job seeker submits quiz answers for an application
     */
    public function submitAnswers(Request $request, $applicationId)
    {
        $user = $request->user();
        $application = Application::with('jobPosting.company.user', 'jobSeeker.user')->findOrFail($applicationId);

        if ($user->role !== 'jobseeker' || $application->job_seeker_id !== $user->jobSeeker->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($application->quizResponses()->exists() || !empty($application->quiz_proctoring_status) || !empty($application->quiz_auto_submitted)) {
            return response()->json(['message' => 'Quiz already submitted for this application'], 409);
        }

        $validator = Validator::make($request->all(), [
            'answers'                      => 'present|array',
            'answers.*.question_id'        => 'required|exists:quiz_questions,id',
            'answers.*.selected_answer'    => 'required|string',
            'tab_switches'                 => 'nullable|integer|min:0|max:100',
            'auto_submitted'               => 'nullable|boolean',
            'submission_reason'            => 'nullable|string|in:completed,time_expired,tab_switch_violation,early_exit',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $answers = collect($request->input('answers', []));
        $questionIds = $answers->pluck('question_id');

        if ($questionIds->unique()->count() !== $questionIds->count()) {
            return response()->json(['message' => 'Each quiz question can only be answered once'], 422);
        }

        $questions = $questionIds->isNotEmpty()
            ? QuizQuestion::whereIn('id', $questionIds->all())->get()->keyBy('id')
            : collect();
        $companyId = $application->jobPosting->company_id;

        if ($questions->contains(fn ($question) => $question->company_id !== $companyId)) {
            return response()->json(['message' => 'Invalid quiz question for this application'], 422);
        }

        // Enforce that submitted answers match the exact questions assigned to this session (prevents payload tampering)
        $assignedIds = $application->assigned_quiz_question_ids;
        if (is_array($assignedIds) && !empty($assignedIds) && $questionIds->isNotEmpty()) {
            $unassigned = $questionIds->diff($assignedIds);
            if ($unassigned->isNotEmpty()) {
                return response()->json(['message' => 'Submitted questions do not match your assigned assessment session'], 422);
            }
        }

        $submissionReason = (string) $request->input('submission_reason', 'completed');
        $tabSwitches = max((int) ($application->quiz_tab_switches ?? 0), (int) $request->input('tab_switches', 0));
        $autoSubmitted = (bool) $request->boolean('auto_submitted', false) || $submissionReason !== 'completed';

        if (!$autoSubmitted && $answers->isEmpty()) {
            return response()->json(['message' => 'Please answer at least one quiz question before submitting'], 422);
        }

        // Check server-side timer deadline (allow 15s network grace)
        $serverTimeExpired = false;
        try {
            $timeLimitMinutes = (int) ($application->jobPosting?->company?->quiz_time_limit_minutes ?? 10);
            if ($timeLimitMinutes <= 0) {
                $timeLimitMinutes = 10;
            }
            if (!empty($application->quiz_started_at)) {
                $elapsed = max(0, (int) $application->quiz_started_at->diffInSeconds(now(), false));
                if ($elapsed > ($timeLimitMinutes * 60) + 15) {
                    $serverTimeExpired = true;
                    $autoSubmitted = true;
                    if ($submissionReason === 'completed') {
                        $submissionReason = 'time_expired';
                    }
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }

        $totalCorrect = 0;
        $totalAnswered = $answers->count();
        // Grade against full assigned question count so letting timer expire early cannot inflate percentage
        $totalExpectedQuestions = max(is_array($assignedIds) ? count($assignedIds) : 0, $totalAnswered);

        $softSkillScore = ($totalExpectedQuestions > 0 && $totalAnswered > 0)
            ? DB::transaction(function () use ($answers, $application, $questions, $totalExpectedQuestions, &$totalCorrect) {
                foreach ($answers as $answer) {
                    $question = $questions->get($answer['question_id']);
                    $isCorrect = trim((string) $question->correct_answer) === trim((string) $answer['selected_answer']);

                    if ($isCorrect) {
                        $totalCorrect++;
                    }

                    QuizResponse::create([
                        'application_id'  => $application->id,
                        'question_id'     => $answer['question_id'],
                        'selected_answer' => $answer['selected_answer'],
                        'is_correct'      => $isCorrect,
                    ]);
                }

                return round(($totalCorrect / $totalExpectedQuestions) * 100, 2);
            })
            : 0.0;

        $proctoringStatus = 'clean';
        if ($tabSwitches >= 1 || $submissionReason === 'tab_switch_violation') {
            $proctoringStatus = 'flagged_tab_switch';
        } elseif ($submissionReason === 'time_expired' || $serverTimeExpired) {
            $proctoringStatus = 'time_expired';
        } elseif ($submissionReason === 'early_exit') {
            $proctoringStatus = 'early_exit';
        }

        // Recalculate final score using company's multi-factor rubric policy (Skills, Education, Experience, Quiz)
        $job = $application->jobPosting;
        $similarityScore = (float) ($application->similarity_score ?? 0);
        $skillGapScore   = (float) ($application->skill_gap_score ?? 0);
        $educationScore  = (float) ($application->education_score ?? 100);
        $experienceScore = (float) ($application->experience_score ?? 100);
        $isBelowEdu      = ($application->education_match_status === 'below_minimum');

        $rubric = \App\Services\EducationScorer::calculateRubricScore(
            $job,
            $similarityScore,
            $skillGapScore,
            $educationScore,
            $experienceScore,
            $softSkillScore,
            $isBelowEdu
        );

        $finalScore = $rubric['final_score'];

        $application->soft_skill_score = $softSkillScore;
        $application->final_score = $finalScore;
        try {
            if (\Illuminate\Support\Facades\Schema::hasColumn('applications', 'quiz_tab_switches')) {
                $application->quiz_tab_switches = $tabSwitches;
                $application->quiz_auto_submitted = $autoSubmitted;
                $application->quiz_proctoring_status = $proctoringStatus;
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }
        if ($proctoringStatus === 'flagged_tab_switch') {
            $application->company_notes = trim(($application->company_notes ? $application->company_notes . "\n" : '') . "⚠ Proctoring Alert: Quiz was auto-submitted after {$tabSwitches} tab/window switch violation(s).");
        }
        $application->save();

        // Check if application was pending and updated final score qualifies for auto-shortlisting
        // STRICT RULE: Candidates below minimum education OR flagged for tab-switch cheating can NEVER be auto-shortlisted!
        $previousStatus = $application->status;
        $isFlaggedCheating = ($proctoringStatus === 'flagged_tab_switch');
        $isNewlyAutoShortlisted = ($previousStatus === Application::STATUS_PENDING && $finalScore >= 75 && !$isBelowEdu && !$isFlaggedCheating);
        $companyUserId = $application->jobPosting?->company?->user_id;

        if ($isNewlyAutoShortlisted) {
            $application->status = Application::STATUS_SHORTLISTED;
            $application->company_notes = "✨ Automatically shortlisted following skill assessment completion (Final Match Score: {$finalScore}%).";
            $application->save();

            try {
                \App\Services\CloudEmailService::sendMailable($user->email, $user->name, new ShortlistMail($application));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Auto-shortlist email after quiz failed: ' . $e->getMessage());
            }

            // In-app notification to candidate
            if (\App\Models\User::find($user->id)?->notificationEnabledFor('application_shortlisted')) {
                AppNotification::create([
                    'user_id' => $user->id,
                    'actor_id' => $companyUserId,
                    'type' => 'application_shortlisted',
                    'title' => '✨ Application Shortlisted!',
                    'message' => 'Congratulations! Your assessment score helped you qualify for shortlisting for ' . $application->jobPosting->title . ' (Final Match Score: ' . $finalScore . '%).',
                    'data' => [
                        'link' => '/my-applications?application=' . $application->id,
                        'application_id' => $application->id,
                        'job_id' => $application->job_id,
                    ],
                ]);
                UserCache::forgetUnreadNotifications($user->id);
            }
        }

        if ($companyUserId && $companyUserId !== $user->id) {
            if ($isNewlyAutoShortlisted) {
                AppNotification::create([
                    'user_id' => $companyUserId,
                    'actor_id' => $user->id,
                    'type' => 'candidate_auto_shortlisted',
                    'title' => '🔥 Star Candidate Shortlisted (Quiz Completed)',
                    'message' => '✨ ' . $user->name . ' scored ' . $softSkillScore . '% on the assessment and was auto-shortlisted with a final match score of ' . $finalScore . '% for ' . $application->jobPosting->title . '.',
                    'data' => [
                        'link' => '/company/applicants?application=' . $application->id,
                        'application_id' => $application->id,
                        'job_id' => $application->job_id,
                        'soft_skill_score' => $softSkillScore,
                        'final_score' => $finalScore,
                    ],
                ]);
                UserCache::forgetUnreadNotifications($companyUserId);
            } elseif (\App\Models\User::find($companyUserId)?->notificationEnabledFor('candidate_quiz_submitted')) {
                AppNotification::create([
                    'user_id' => $companyUserId,
                    'actor_id' => $user->id,
                    'type' => 'candidate_quiz_submitted',
                    'title' => 'Quiz submitted',
                    'message' => $user->name . ' submitted the quiz for ' . $application->jobPosting->title . ' (Score: ' . $softSkillScore . '%, Final Match: ' . $finalScore . '%).',
                    'data' => [
                        'link' => '/company/applicants?application=' . $application->id,
                        'application_id' => $application->id,
                        'job_id' => $application->job_id,
                        'soft_skill_score' => $softSkillScore,
                        'final_score' => $finalScore,
                    ],
                ]);
                UserCache::forgetUnreadNotifications($companyUserId);
            }
        }

        return response()->json([
            'message'                => $autoSubmitted
                ? ($proctoringStatus === 'flagged_tab_switch'
                    ? 'Quiz auto-submitted due to tab-switch violation'
                    : ($proctoringStatus === 'early_exit'
                        ? 'Quiz auto-submitted upon closing exam'
                        : 'Quiz auto-submitted due to timer expiration'))
                : 'Quiz submitted successfully',
            'soft_skill_score'       => $softSkillScore,
            'similarity_score'       => $similarityScore,
            'skill_gap_score'        => $skillGapScore,
            'final_score'            => $finalScore,
            'correct_answers'        => $totalCorrect,
            'total_questions'        => $totalExpectedQuestions,
            'quiz_submitted'         => true,
            'quiz_proctoring_status' => $proctoringStatus,
            'quiz_tab_switches'      => $tabSwitches,
            'quiz_auto_submitted'    => $autoSubmitted,
        ]);
    }
}
