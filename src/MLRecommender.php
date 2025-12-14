<?php
namespace App;

use Phpml\Math\Distance\Euclidean;
use Phpml\Math\Distance\Cosine;

class MLRecommender {
    private $db;
    private $userId;

    public function __construct($database, $userId) {
        $this->db = $database;
        $this->userId = $userId;
    }

    /**
     * Get user profile vector based on skills and experience
     */
    private function getUserVector() {
        $stmt = $this->db->prepare("
            SELECT skill_name, proficiency_level 
            FROM user_skills 
            WHERE user_id = ?
        ");
        $stmt->execute([$this->userId]);
        $userSkills = $stmt->fetchAll();

        $stmt = $this->db->prepare("SELECT experience_years FROM users WHERE id = ?");
        $stmt->execute([$this->userId]);
        $user = $stmt->fetch();

        return [
            'skills' => $userSkills,
            'experience' => $user['experience_years'] ?? 0
        ];
    }

    /**
     * Calculate similarity score between user and job
     */
    private function calculateSimilarity($userVector, $job) {
        $requiredSkills = array_filter(array_map('trim', explode(',', $job['required_skills'])));

        // Build a lookup of user's proficiency by skill (lowercased)
        $userProfs = [];
        foreach ($userVector['skills'] as $us) {
            $userProfs[strtolower($us['skill_name'])] = intval($us['proficiency_level'] ?? 0);
        }

        // Skill match score (0-100) using proficiency weighting
        $totalRequired = count($requiredSkills);
        $skillAccum = 0;
        $matchedCount = 0;
        if ($totalRequired > 0) {
            foreach ($requiredSkills as $rs) {
                $key = strtolower($rs);
                $prof = $userProfs[$key] ?? 0; // 0-10 scale expected
                if ($prof > 0) $matchedCount++;
                // accumulate normalized proficiency (0-1)
                $skillAccum += min(10, max(0, $prof)) / 10.0;
            }
            // average normalized proficiency across required skills, then scale to 0-100
            $skillScore = ($skillAccum / $totalRequired) * 100.0;
        } else {
            $skillScore = 0;
        }

        // Experience score (0-100)
        // Option 1 behaviour: do NOT penalize users who have MORE experience than required.
        $jobReq = floatval($job['experience_required'] ?? 0);
        $userExp = floatval($userVector['experience']);
        $expDiff = max(0, $jobReq - $userExp); // only positive when user is UNDER the requirement
        // penalty: 5 points per year under; adjust as needed
        $experienceScore = max(0, 100 - ($expDiff * 5));

        // Weighted final score (weights can be tuned)
        $skillWeight = 0.7;
        $expWeight = 0.3;

        // Important: if the user matches none of the required skills, do not let experience alone produce a high score
        if ($matchedCount === 0) {
            $finalScore = 0.0;
        } else {
            $finalScore = ($skillScore * $skillWeight) + ($experienceScore * $expWeight);
        }

        return [
            'score' => round($finalScore, 2),
            'matched_skills' => $matchedCount,
            'total_skills' => $totalRequired
        ];
    }

    /**
     * Get job recommendations using ML algorithm
     */
    public function getRecommendations($limit = 10) {
        $userVector = $this->getUserVector();
        
        // Get all jobs
        $stmt = $this->db->query("SELECT * FROM jobs ORDER BY created_at DESC");
        $jobs = $stmt->fetchAll();

        $recommendations = [];

        foreach ($jobs as $job) {
            $similarity = $this->calculateSimilarity($userVector, $job);
            
            $recommendations[] = [
                'job' => $job,
                'match_score' => $similarity['score'],
                'matched_skills' => $similarity['matched_skills'],
                'total_skills' => $similarity['total_skills']
            ];
        }

        // Optionally filter out zero (or near-zero) matches so irrelevant jobs don't appear.
        $minScoreThreshold = 0.01; // change to e.g. 1.0 to require >=1%
        $recommendations = array_values(array_filter($recommendations, function($r) use ($minScoreThreshold) {
            return ($r['match_score'] ?? 0) > $minScoreThreshold;
        }));

        // Sort by match score descending
        usort($recommendations, function($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        // Decide how many to save for quick access (keep reasonable default)
        $saveLimit = is_null($limit) ? 50 : $limit;
        $this->saveRecommendations(array_slice($recommendations, 0, $saveLimit));

        // If limit is null return the full list (for pagination), otherwise return requested slice
        return is_null($limit) ? $recommendations : array_slice($recommendations, 0, $limit);
    }

    /**
     * Save recommendations to database
     */
    private function saveRecommendations($recommendations) {
        // Clear old recommendations
        $stmt = $this->db->prepare("DELETE FROM recommendations WHERE user_id = ?");
        $stmt->execute([$this->userId]);

        // Insert new recommendations
        $stmt = $this->db->prepare("
            INSERT INTO recommendations (user_id, job_id, match_score) 
            VALUES (?, ?, ?)
        ");

        foreach ($recommendations as $rec) {
            $stmt->execute([
                $this->userId,
                $rec['job']['id'],
                $rec['match_score']
            ]);
        }
    }

    /**
     * Get skill suggestions based on popular skills
     */
    public function getSuggestedSkills() {
        return [
            'Programming' => ['PHP', 'JavaScript', 'Python', 'Java', 'C#', 'Ruby'],
            'Web' => ['HTML', 'CSS', 'React', 'Vue', 'Angular', 'Node.js'],
            'Database' => ['MySQL', 'PostgreSQL', 'MongoDB', 'Redis', 'Oracle'],
            'Framework' => ['Laravel', 'Symfony', 'Django', 'Spring', 'Express'],
            'Tools' => ['Git', 'Docker', 'AWS', 'Linux', 'Jenkins', 'Kubernetes'],
            'Other' => ['API', 'REST', 'GraphQL', 'Microservices', 'TDD', 'Agile']
        ];
    }
}
?>