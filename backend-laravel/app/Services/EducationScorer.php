<?php

namespace App\Services;

use App\Models\JobPosting;

class EducationScorer
{
    /**
     * Standard education hierarchy map: higher number means higher academic qualification.
     */
    public const EDUCATION_HIERARCHY = [
        'none'         => 0,
        'matric'       => 1,
        'intermediate' => 2,
        'bachelor'     => 3,
        'master'       => 4,
        'phd'          => 5,
    ];

    public const EDUCATION_LABELS = [
        'none'         => 'No Requirement',
        'matric'       => 'Matriculation / O-Levels (10 Years)',
        'intermediate' => 'Intermediate / A-Levels / FSc / ICS (12 Years)',
        'bachelor'     => 'Bachelor / BS / BSc (16 Years)',
        'master'       => 'Master / MS / MPhil (18 Years)',
        'phd'          => 'PhD / Doctorate',
    ];

    /**
     * Detect candidate's highest education tier from resume text and profile.
     */
    public static function detectCandidateEducation(?string $resumeText, ?string $profileEducation = null): array
    {
        $combined = mb_strtolower(trim(($profileEducation ?? '') . "\n" . ($resumeText ?? '')));

        if (empty($combined)) {
            return [
                'level' => 'none',
                'rank' => 0,
                'label' => 'Not Specified',
            ];
        }

        // 1. Check PhD
        if (preg_match('/\b(ph\.?d|doctorate|doctor of philosophy|post[\s-]?doc|dphil)\b/i', $combined)) {
            return [
                'level' => 'phd',
                'rank' => 5,
                'label' => self::EDUCATION_LABELS['phd'],
            ];
        }

        // 2. Check Master / MS / MPhil
        if (preg_match('/\b(ms|m\.s|m\.phil|mphil|master[\'s]?|msc|m\.sc|mba|mcs|m\.com|post[\s-]?graduat\w*|18[\s-]?years?)\b/i', $combined)) {
            return [
                'level' => 'master',
                'rank' => 4,
                'label' => self::EDUCATION_LABELS['master'],
            ];
        }

        // 3. Check Bachelor / BS / BSc
        if (preg_match('/\b(bs|b\.s|bsc|b\.sc|bcs|b\.c\.s|b\.e|bba|bcom|b\.com|bachelor[\'s]?|undergraduat\w*|graduation|graduated|16[\s-]?years?|software engineer|computer science)\b/i', $combined)) {
            return [
                'level' => 'bachelor',
                'rank' => 3,
                'label' => self::EDUCATION_LABELS['bachelor'],
            ];
        }

        // 4. Check Intermediate / A-Levels / FSc / ICS
        if (preg_match('/\b(intermediate|hssc|h\.s\.s\.c|fsc|f\.sc|ics|i\.c\.s|icom|i\.com|f\.a|fa|a[\s-]?levels?|dae|diploma|higher secondary|12[\s-]?years?)\b/i', $combined)) {
            return [
                'level' => 'intermediate',
                'rank' => 2,
                'label' => self::EDUCATION_LABELS['intermediate'],
            ];
        }

        // 5. Check Matric / O-Levels / High School
        if (preg_match('/\b(matric|matriculation|ssc|s\.s\.c|o[\s-]?levels?|secondary school|high school|10th\b)/i', $combined)) {
            return [
                'level' => 'matric',
                'rank' => 1,
                'label' => self::EDUCATION_LABELS['matric'],
            ];
        }

        return [
            'level' => 'none',
            'rank' => 0,
            'label' => 'Unspecified',
        ];
    }

    /**
     * Evaluate education compliance and calculate score.
     */
    public static function evaluateEducation(string $requiredLevel, array $candidateInfo): array
    {
        $reqKey = strtolower(trim($requiredLevel ?: 'bachelor'));
        $reqRank = self::EDUCATION_HIERARCHY[$reqKey] ?? 3; // Default BS

        $candRank = (int) ($candidateInfo['rank'] ?? 0);
        $candKey = $candidateInfo['level'] ?? 'none';
        $candLabel = $candidateInfo['label'] ?? 'Unspecified';

        if ($reqRank === 0) {
            return [
                'score' => 100.0,
                'status' => 'met',
                'is_below_minimum' => false,
                'candidate_level' => $candKey,
                'candidate_label' => $candLabel,
                'required_label' => self::EDUCATION_LABELS['none'],
                'message' => 'No minimum degree requirement for this role.',
            ];
        }

        if ($candRank >= $reqRank) {
            $isExceeded = $candRank > $reqRank;
            return [
                'score' => $isExceeded ? 100.0 : 100.0,
                'status' => $isExceeded ? 'exceeded' : 'met',
                'is_below_minimum' => false,
                'candidate_level' => $candKey,
                'candidate_label' => $candLabel,
                'required_label' => self::EDUCATION_LABELS[$reqKey] ?? 'Bachelor',
                'message' => $isExceeded
                    ? "✓ Exceeds Education Requirement ({$candLabel} vs required " . (self::EDUCATION_LABELS[$reqKey] ?? '') . ")"
                    : "✓ Meets Education Requirement ({$candLabel})",
            ];
        }

        // Candidate is below minimum requirement
        $deficit = $reqRank - $candRank;
        $score = match ($deficit) {
            1 => 35.0,  // e.g. Required BS (3), has Intermediate (2)
            default => 10.0, // e.g. Required BS (3), has Matric (1)
        };

        if ($candRank === 0) {
            $score = 15.0;
        }

        return [
            'score' => $score,
            'status' => 'below_minimum',
            'is_below_minimum' => true,
            'candidate_level' => $candKey,
            'candidate_label' => $candLabel,
            'required_label' => self::EDUCATION_LABELS[$reqKey] ?? 'Bachelor',
            'message' => "⚠ Education Criteria Unmet: Job requires " . (self::EDUCATION_LABELS[$reqKey] ?? '') . ", but applicant has {$candLabel}.",
        ];
    }

    /**
     * Evaluate experience level.
     */
    public static function evaluateExperience(?string $requiredLevel, ?string $resumeText, ?string $profileExperience = null): array
    {
        $req = strtolower(trim($requiredLevel ?: 'entry'));
        $combined = mb_strtolower(trim(($profileExperience ?? '') . "\n" . ($resumeText ?? '')));

        // Estimate years of experience
        $years = 0;
        if (preg_match('/(\d+)\+?\s*years?(\s+of)?\s+experience/i', $combined, $matches)) {
            $years = (int) $matches[1];
        } elseif (preg_match('/experience\s*:\s*(\d+)\+?\s*years?/i', $combined, $matches)) {
            $years = (int) $matches[1];
        }

        $minExpectedYears = match ($req) {
            'junior' => 1,
            'mid'    => 3,
            'senior' => 5,
            'lead'   => 8,
            default  => 0, // entry
        };

        if ($minExpectedYears === 0) {
            $score = 100.0;
        } elseif ($years >= $minExpectedYears) {
            $score = 100.0;
        } elseif ($years > 0) {
            $score = round(($years / $minExpectedYears) * 100, 2);
        } else {
            $score = 50.0; // Moderate baseline if experience not explicitly numbered
        }

        return [
            'score' => min(100.0, max(0.0, $score)),
            'detected_years' => $years,
            'expected_level' => $req,
        ];
    }

    /**
     * Compute final composite score according to company's customized rubric policy.
     */
    public static function calculateRubricScore(
        JobPosting $job,
        float $similarityScore,
        float $skillGapScore,
        float $educationScore,
        float $experienceScore,
        float $quizScore,
        bool $isBelowMinimumEducation = false
    ): array {
        // Read custom weights from job posting or defaults
        $wSkills = $job->weight_skills ?? 35;
        $wEdu = $job->weight_education ?? 25;
        $wExp = $job->weight_experience ?? 20;
        $wQuiz = $job->weight_quiz ?? 20;

        $totalWeight = $wSkills + $wEdu + $wExp + $wQuiz;
        if ($totalWeight <= 0) {
            $wSkills = 35;
            $wEdu = 25;
            $wExp = 20;
            $wQuiz = 20;
            $totalWeight = 100;
        }

        // Composite skill score: 60% semantic similarity + 40% hard skill match
        $skillsComposite = round(($similarityScore * 0.60) + ($skillGapScore * 0.40), 2);

        // Weighted ATS score
        $rawScore = (
            ($skillsComposite * ($wSkills / $totalWeight)) +
            ($educationScore * ($wEdu / $totalWeight)) +
            ($experienceScore * ($wExp / $totalWeight)) +
            ($quizScore * ($wQuiz / $totalWeight))
        );

        $finalScore = round($rawScore, 2);

        // STRICT POLICY ENFORCEMENT:
        // If candidate fails the minimum education requirement and strict policy is active,
        // their score is strictly capped at 44% (Low Match) so they CANNOT outscore a qualified BS candidate!
        $strictPolicy = $job->strict_education ?? true;
        if ($isBelowMinimumEducation && $strictPolicy) {
            if ($finalScore > 44.0) {
                $finalScore = 44.0;
            }
        }

        return [
            'final_score' => $finalScore,
            'skills_composite' => $skillsComposite,
            'weights' => [
                'skills' => $wSkills,
                'education' => $wEdu,
                'experience' => $wExp,
                'quiz' => $wQuiz,
            ],
            'strict_penalty_applied' => ($isBelowMinimumEducation && $strictPolicy),
        ];
    }
}
