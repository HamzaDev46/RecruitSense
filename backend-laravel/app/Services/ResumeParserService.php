<?php

namespace App\Services;

use App\Models\Resume;
use App\Models\JobSeeker;
use App\Support\UserCache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ResumeParserService
{
    /**
     * Common skills taxonomy across Software, IT, Engineering, Multimedia, Admin, and Management.
     */
    public const SKILLS_DICTIONARY = [
        // Programming & Web
        'React', 'React.js', 'Next.js', 'Vue', 'Vue.js', 'Angular', 'Node', 'Node.js', 'Express', 'Express.js',
        'JavaScript', 'TypeScript', 'HTML', 'HTML5', 'CSS', 'CSS3', 'Tailwind CSS', 'Bootstrap', 'Sass',
        'PHP', 'Laravel', 'Symfony', 'CodeIgniter', 'Python', 'Django', 'Flask', 'FastAPI',
        'Java', 'Spring Boot', 'C++', 'C#', '.NET', 'ASP.NET', 'Ruby', 'Ruby on Rails', 'Go', 'Golang', 'Rust',

        // Databases & Caching
        'SQL', 'MySQL', 'PostgreSQL', 'SQLite', 'MongoDB', 'Redis', 'Cassandra', 'Oracle', 'Firebase', 'Supabase',

        // Cloud & DevOps
        'AWS', 'Amazon Web Services', 'Azure', 'Google Cloud', 'GCP', 'Docker', 'Kubernetes', 'CI/CD',
        'Git', 'GitHub', 'GitLab', 'Linux', 'Ubuntu', 'Nginx', 'Apache', 'Terraform',

        // AI, ML & Data
        'Machine Learning', 'Deep Learning', 'Data Science', 'Data Analysis', 'NLP', 'Computer Vision',
        'TensorFlow', 'PyTorch', 'Scikit-Learn', 'Pandas', 'NumPy', 'Power BI', 'Tableau', 'Excel',

        // Multimedia & Technical Support
        'Multimedia Operations', 'Projector Setup', 'Audio Visual', 'Sound Systems', 'Video Conferencing',
        'Event Support', 'Technical Troubleshooting', 'Hardware Maintenance', 'Network Administration',
        'System Administration', 'IT Support', 'Helpdesk', 'CCTV', 'Equipment Calibration', 'Lab Safety',

        // Mobile App Development
        'Flutter', 'React Native', 'Android', 'iOS', 'Swift', 'Kotlin',

        // Soft Skills & Methodologies
        'Agile', 'Scrum', 'Project Management', 'Team Leadership', 'Communication', 'Problem Solving',
        'Critical Thinking', 'Time Management', 'Conflict Resolution', 'Collaboration', 'Customer Service',
    ];

    /**
     * Parse resume PDF, extract text, skills, education, and experience,
     * and sync with the JobSeeker profile.
     */
    public static function parseAndSyncProfile(Resume $resume, ?JobSeeker $jobSeeker = null): array
    {
        $text = self::extractText($resume->file_path);

        if (empty($text)) {
            Log::info("ResumeParserService: No text extracted for resume {$resume->id}");
            return [
                'skills' => [],
                'education' => null,
                'experience' => null,
                'extracted_text_length' => 0,
            ];
        }

        // 1. Extract Skills
        $extractedSkills = self::extractSkillsFromText($text);
        $skillsString = implode(', ', $extractedSkills);

        // 2. Extract Education
        $eduData = EducationScorer::detectCandidateEducation($text, $jobSeeker?->education);
        $eduTitle = $eduData['label'] ?? null;

        // 3. Extract Experience
        $expSummary = self::extractExperienceSummary($text);

        // 4. Update Resume record
        $resume->update([
            'extracted_text' => $text,
            'parsed_skills'  => $skillsString,
        ]);

        // 5. Sync to JobSeeker Profile
        if ($jobSeeker) {
            $existingSkills = collect(explode(',', (string)$jobSeeker->skills))
                ->map(fn($s) => trim($s))
                ->filter()
                ->all();

            $mergedSkills = collect(array_merge($existingSkills, $extractedSkills))
                ->unique(fn($s) => mb_strtolower($s))
                ->values()
                ->all();

            $jobSeekerUpdates = [];

            if (!empty($mergedSkills)) {
                $jobSeekerUpdates['skills'] = implode(', ', $mergedSkills);
            }

            if (empty($jobSeeker->education) && !empty($eduTitle) && $eduData['level'] !== 'none') {
                $jobSeekerUpdates['education'] = $eduTitle;
            }

            if (empty($jobSeeker->experience) && !empty($expSummary)) {
                $jobSeekerUpdates['experience'] = $expSummary;
            }

            if (!empty($jobSeekerUpdates)) {
                $jobSeeker->update($jobSeekerUpdates);
            }

            if ($jobSeeker->user_id) {
                UserCache::forgetProfile($jobSeeker->user_id);
            }
        }

        return [
            'skills' => $extractedSkills,
            'education' => $eduTitle,
            'experience' => $expSummary,
            'extracted_text_length' => mb_strlen($text),
        ];
    }

    /**
     * Extract text from PDF file path (tries FastAPI first, falls back to native PHP).
     */
    public static function extractText(string $resumePath): string
    {
        // 1. Try FastAPI AI service
        try {
            $aiService = app(AIService::class);
            $fastApiText = $aiService->extractText($resumePath);
            if (!empty(trim((string)$fastApiText))) {
                return trim($fastApiText);
            }
        } catch (\Throwable $e) {
            Log::info("FastAPI extractText failed, falling back to native PHP: " . $e->getMessage());
        }

        // 2. Fallback: Native PHP PDF Stream Extractor
        return self::extractNativePdfText($resumePath);
    }

    /**
     * Native PHP PDF Stream & Text Extractor (No external dependencies required).
     */
    public static function extractNativePdfText(string $resumePath): string
    {
        try {
            $disk = Storage::disk('public');
            if (!$disk->exists($resumePath)) {
                return '';
            }

            $content = $disk->get($resumePath);
            if (empty($content)) {
                return '';
            }

            $extracted = '';

            // Extract from uncompressed text objects: (text) Tj or [(text)] TJ
            if (preg_match_all('/\((.*?)\)\s*Tj/s', $content, $matches)) {
                $extracted .= implode(' ', $matches[1]) . "\n";
            }

            // Extract from compressed streams
            if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $streamMatches)) {
                foreach ($streamMatches[1] as $stream) {
                    $uncompressed = @gzuncompress($stream);
                    if ($uncompressed !== false) {
                        // Extract text within BT ... ET blocks
                        if (preg_match_all('/\((.*?)\)\s*Tj/s', $uncompressed, $subMatches)) {
                            $extracted .= implode(' ', $subMatches[1]) . "\n";
                        }
                        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $uncompressed, $subMatches)) {
                            foreach ($subMatches[1] as $tjBlock) {
                                if (preg_match_all('/\((.*?)\)/s', $tjBlock, $tjText)) {
                                    $extracted .= implode('', $tjText[1]) . ' ';
                                }
                            }
                            $extracted .= "\n";
                        }
                    }
                }
            }

            // Clean escape characters and multiple spaces
            $cleaned = preg_replace('/\\\([()\\\\])/', '$1', $extracted);
            $cleaned = preg_replace('/[^\x20-\x7E\r\n\t]/', ' ', $cleaned);
            $cleaned = preg_replace('/\s+/', ' ', $cleaned);

            return trim($cleaned);
        } catch (\Throwable $e) {
            Log::warning("Native PDF text extraction error: " . $e->getMessage());
            return '';
        }
    }

    /**
     * Extract skills from resume text using word boundary matching.
     */
    public static function extractSkillsFromText(string $text): array
    {
        $found = [];
        $lowerText = ' ' . mb_strtolower($text) . ' ';

        foreach (self::SKILLS_DICTIONARY as $skill) {
            $escaped = preg_quote(mb_strtolower($skill), '/');
            // Match with word boundaries or punctuation boundaries
            if (preg_match('/(?:^|[\s,.\/;:\-_(\[])' . $escaped . '(?:$|[\s,.\/;:\-_)\]])/i', $lowerText)) {
                $found[] = $skill;
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Extract experience summary (e.g. "2+ years of professional experience").
     */
    public static function extractExperienceSummary(string $text): ?string
    {
        // Check "X years of experience" pattern
        if (preg_match('/(\b(?:\d+|one|two|three|four|five|six|seven|eight|nine|ten)\+?\s*(?:years?|yrs?)(?:\s+of)?\s+(?:experience|background|working)\b)/i', $text, $m)) {
            return ucfirst(trim($m[1]));
        }

        // Check date range patterns like "2021 - 2024" or "2020 - Present"
        if (preg_match_all('/\b(20\d{2})\s*(?:-|to|–)\s*(20\d{2}|present|current)\b/i', $text, $m, PREG_SET_ORDER)) {
            $years = count($m);
            return "Demonstrated background spanning multiple project tenures (" . $years . "+ recorded milestones)";
        }

        return null;
    }
}
