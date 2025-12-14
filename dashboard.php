<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

// Get user stats
$userId = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT COUNT(*) as skill_count FROM user_skills WHERE user_id = ?");
$stmt->execute([$userId]);
$skillCount = $stmt->fetch()['skill_count'];

$stmt = $conn->prepare("SELECT COUNT(*) as rec_count FROM recommendations WHERE user_id = ?");
$stmt->execute([$userId]);
$recCount = $stmt->fetch()['rec_count'];

// If user has no skills, don't show stale recommendations count
$displayRecCount = $skillCount > 0 ? (int)$recCount : 0;

$stmt = $conn->query("SELECT COUNT(*) as job_count FROM jobs");
$jobCount = $stmt->fetch()['job_count'];

// Compute matched job count based on user's skills. If user has no skills, show 0
$matchedJobCount = 0;
if ($skillCount > 0) {
    // Fetch user's skills
    $stmt = $conn->prepare("SELECT skill_name FROM user_skills WHERE user_id = ?");
    $stmt->execute([$userId]);
    $skillRows = $stmt->fetchAll();
    $userSkills = array_column($skillRows, 'skill_name');

    if (count($userSkills) > 0) {
        // Build a WHERE clause that checks whether any required_skills contains the user's skill
        $conds = [];
        $params = [];
        foreach ($userSkills as $s) {
            $conds[] = "LOWER(required_skills) LIKE ?";
            $params[] = '%' . strtolower(trim($s)) . '%';
        }

        $sql = "SELECT COUNT(*) as matched_count FROM jobs WHERE " . implode(' OR ', $conds);
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $matchedJobCount = (int) $stmt->fetch()['matched_count'];
    }
}

// For display: if user has skills show matched jobs, otherwise show 0 to indicate no matches yet
$displayJobCount = $skillCount > 0 ? $matchedJobCount : 0;

include 'includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1>Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>! 👋</h1>
        <p class="text-muted">Here's your job search overview</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="fas fa-lightbulb"></i>
            </div>
            <div class="stat-content">
                <h3><?= $skillCount ?></h3>
                <p>Your Skills</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-content">
                <h3><?= $displayRecCount ?></h3>
                <p>Recommendations</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <i class="fas fa-briefcase"></i>
            </div>
            <div class="stat-content">
                <h3><?= $displayJobCount ?></h3>
                <p>Available Jobs</p>
            </div>
        </div>
    </div>

    <div class="dashboard-actions">
        <div class="action-card">
            <i class="fas fa-user-edit"></i>
            <h3>Complete Your Profile</h3>
            <p>Add your skills and experience to get better recommendations</p>
            <a href="profile.php" class="btn btn-primary">
                <i class="fas fa-arrow-right"></i> Go to Profile
            </a>
        </div>

        <div class="action-card">
            <i class="fas fa-magic"></i>
            <h3>Get Recommendations</h3>
            <p>Our AI will find the best job matches for you</p>
            <a href="recommendations.php" class="btn btn-success">
                <i class="fas fa-robot"></i> Generate Matches
            </a>
        </div>
    </div>

    <?php if ($skillCount > 0): ?>
    <div class="recent-section">
        <h2><i class="fas fa-clock"></i> Your Skills</h2>
        <?php
        $stmt = $conn->prepare("SELECT skill_name, proficiency_level FROM user_skills WHERE user_id = ? ORDER BY proficiency_level DESC LIMIT 10");
        $stmt->execute([$userId]);
        $skills = $stmt->fetchAll();
        ?>
        <div class="skill-tags">
            <?php foreach ($skills as $skill): ?>
                <span class="skill-tag" style="opacity: <?= $skill['proficiency_level'] / 10 ?>;">
                    <?= htmlspecialchars($skill['skill_name']) ?>
                    <span class="skill-level"><?= $skill['proficiency_level'] ?>/10</span>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>