<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';
require_once 'vendor/autoload.php';

use App\MLRecommender;

$userId = $_SESSION['user_id'];

// Fetch user's skill names for matching display
$stmt = $conn->prepare("SELECT skill_name FROM user_skills WHERE user_id = ?");
$stmt->execute([$userId]);
$userSkillRows = $stmt->fetchAll();
$userSkillNames = array_map(function($r){ return strtolower($r['skill_name']); }, $userSkillRows);

// Check if user has skills
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM user_skills WHERE user_id = ?");
$stmt->execute([$userId]);
$skillCount = $stmt->fetch()['count'];

 $recommendations = [];
 $processingTime = 0;

 $perPage = 10;
 $page = max(1, intval($_GET['page'] ?? 1));

 if ($skillCount > 0) {
    $startTime = microtime(true);

    // Generate recommendations using ML (request full list for pagination)
    $recommender = new MLRecommender($conn, $userId);
    $allRecommendations = $recommender->getRecommendations(null);

    $totalRecs = count($allRecommendations);
    $pages = max(1, ceil($totalRecs / $perPage));
    $offset = ($page - 1) * $perPage;
    $recommendations = array_slice($allRecommendations, $offset, $perPage);

    $processingTime = round((microtime(true) - $startTime) * 1000, 2);
 }

include 'includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1><i class="fas fa-star"></i> Job Recommendations</h1>
        <p class="text-muted">Powered by Machine Learning Algorithm</p>
    </div>

    <?php if ($skillCount == 0): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>No skills added yet!</strong> Please add your skills in the 
            <a href="profile.php">profile page</a> to get personalized recommendations.
        </div>
    <?php else: ?>
        <div class="ml-info">
            <div class="ml-badge">
                <i class="fas fa-robot"></i>
                <span>ML Algorithm Active</span>
            </div>
            <div class="ml-stats">
                <span><i class="fas fa-clock"></i> Processing Time: <?= $processingTime ?>ms</span>
                <span><i class="fas fa-brain"></i> <?= count($recommendations) ?> Jobs Analyzed</span>
                <span><i class="fas fa-check-circle"></i> <?= $skillCount ?> Skills Matched</span>
            </div>
        </div>

        <?php if (count($recommendations) > 0): ?>
            <div class="recommendations-grid">
                <?php foreach ($recommendations as $rec): 
                    $job = $rec['job'];
                    $matchScore = $rec['match_score'];
                    $matchedSkills = $rec['matched_skills'];
                    $totalSkills = $rec['total_skills'];
                    
                    // Determine match level
                    $matchLevel = 'low';
                    $matchColor = '#dc3545';
                    if ($matchScore >= 80) {
                        $matchLevel = 'excellent';
                        $matchColor = '#28a745';
                    } elseif ($matchScore >= 60) {
                        $matchLevel = 'good';
                        $matchColor = '#17a2b8';
                    } elseif ($matchScore >= 40) {
                        $matchLevel = 'fair';
                        $matchColor = '#ffc107';
                    }
                ?>
                    <div id="job-<?= $job['id'] ?>" class="job-card <?= $matchLevel ?>">
                        <div class="job-header">
                            <div>
                                <h3 class="job-title"><?= htmlspecialchars($job['title']) ?></h3>
                                <p class="job-company">
                                    <i class="fas fa-building"></i> 
                                    <?= htmlspecialchars($job['company']) ?>
                                </p>
                            </div>
                            <div class="match-score" style="background: linear-gradient(135deg, <?= $matchColor ?> 0%, <?= $matchColor ?>dd 100%);">
                                <div class="match-percentage"><?= number_format($matchScore, 0) ?>%</div>
                                <div class="match-label">Match</div>
                            </div>
                        </div>

                        <p class="job-description"><?= htmlspecialchars($job['description']) ?></p>

                        <div class="job-details">
                            <div class="job-detail">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($job['location']) ?>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-dollar-sign"></i>
                                <?= htmlspecialchars($job['salary_range']) ?>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-briefcase"></i>
                                <?= $job['experience_required'] ?> year(s) exp.
                            </div>
                        </div>

                        <div class="job-skills">
                            <strong><i class="fas fa-code"></i> Required Skills:</strong>
                            <div class="skill-tags-small">
                                <?php 
                                $requiredSkills = array_map('trim', explode(',', $job['required_skills']));
                                foreach ($requiredSkills as $reqSkill): 
                                ?>
                                    <span class="skill-tag-small"><?= htmlspecialchars($reqSkill) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="job-match-info">
                            <div class="match-bar">
                                <div class="match-bar-fill" 
                                     style="width: <?= $matchScore ?>%; background: <?= $matchColor ?>;">
                                </div>
                            </div>
                            <p class="match-text">
                                <i class="fas fa-check-circle"></i>
                                You match <?= $matchedSkills ?> out of <?= $totalSkills ?> required skills
                            </p>
                        </div>

                        <div class="job-actions">
                            <button class="btn btn-info btn-job-info"
                                data-job-id="<?= $job['id'] ?>"
                                data-title="<?= htmlspecialchars($job['title'], ENT_QUOTES) ?>"
                                data-company="<?= htmlspecialchars($job['company'], ENT_QUOTES) ?>"
                                data-description="<?= htmlspecialchars($job['description'], ENT_QUOTES) ?>"
                                data-location="<?= htmlspecialchars($job['location'], ENT_QUOTES) ?>"
                                data-salary="<?= htmlspecialchars($job['salary_range'], ENT_QUOTES) ?>"
                                data-experience="<?= htmlspecialchars($job['experience_required'], ENT_QUOTES) ?>"
                                data-skills="<?= htmlspecialchars($job['required_skills'], ENT_QUOTES) ?>"
                                data-match-score="<?= number_format($matchScore, 2) ?>"
                                data-total-skills="<?= $totalSkills ?>"
                                data-matched-skill-names="<?php
                                    $reqs = array_map('trim', explode(',', $job['required_skills']));
                                    $matchedNames = [];
                                    foreach ($reqs as $r) {
                                        if (in_array(strtolower($r), $userSkillNames)) $matchedNames[] = $r;
                                    }
                                    echo htmlspecialchars(implode(',', $matchedNames), ENT_QUOTES);
                                ?>">
                                <i class="fas fa-info-circle"></i> More information about this job
                            </button>
                            <button class="btn btn-secondary btn-save-job"
                                data-job-id="<?= $job['id'] ?>"
                                data-title="<?= htmlspecialchars($job['title'], ENT_QUOTES) ?>"
                                data-company="<?= htmlspecialchars($job['company'], ENT_QUOTES) ?>">
                                <i class="fas fa-bookmark"></i> Save
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
                <!-- Pagination -->
                <?php if (!empty($pages) && $pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page-1 ?>" class="btn btn-outline">&laquo; Prev</a>
                        <?php endif; ?>
                        <span>Page <?= $page ?> of <?= $pages ?></span>
                        <?php if ($page < $pages): ?>
                            <a href="?page=<?= $page+1 ?>" class="btn btn-outline">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h3>No matching jobs found</h3>
                <p>Try adding more skills to your profile to get better recommendations</p>
                <a href="profile.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add More Skills
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>