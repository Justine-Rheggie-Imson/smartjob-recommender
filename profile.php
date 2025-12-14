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
$message = '';
$error = '';

// Handle skill addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_skill'])) {
    $skillName = trim($_POST['skill_name']);
    $proficiency = intval($_POST['proficiency']);

    if (!empty($skillName)) {
        // Check if skill already exists
        $stmt = $conn->prepare("SELECT id FROM user_skills WHERE user_id = ? AND LOWER(skill_name) = LOWER(?)");
        $stmt->execute([$userId, $skillName]);
        
        if ($stmt->fetch()) {
            $error = 'Skill already added';
            // If AJAX request, return JSON
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $error]);
                exit;
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO user_skills (user_id, skill_name, proficiency_level) VALUES (?, ?, ?)");
            if ($stmt->execute([$userId, $skillName, $proficiency])) {
                $message = 'Skill added successfully!';
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    $newId = $conn->lastInsertId();
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'message' => $message,
                        'skill' => [
                            'id' => (int)$newId,
                            'skill_name' => $skillName,
                            'proficiency' => (int)$proficiency
                        ]
                    ]);
                    exit;
                }
            }
        }
    }
}

// Handle skill deletion
if (isset($_GET['delete_skill'])) {
    $skillId = intval($_GET['delete_skill']);
    $stmt = $conn->prepare("DELETE FROM user_skills WHERE id = ? AND user_id = ?");
    $stmt->execute([$skillId, $userId]);
    $message = 'Skill removed';
    // If AJAX request, return JSON so client can remove DOM element without reload
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => $message, 'skill_id' => $skillId]);
        exit;
    }
    header('Location: profile.php');
    exit;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $experience = intval($_POST['experience']);
    $stmt = $conn->prepare("UPDATE users SET experience_years = ? WHERE id = ?");
    if ($stmt->execute([$experience, $userId])) {
        $message = 'Profile updated successfully!';
    }
}

// Get user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Get user skills
$stmt = $conn->prepare("SELECT * FROM user_skills WHERE user_id = ? ORDER BY proficiency_level DESC");
$stmt->execute([$userId]);
$skills = $stmt->fetchAll();

// Get suggested skills
$recommender = new MLRecommender($conn, $userId);
$suggestedSkills = $recommender->getSuggestedSkills();

include 'includes/header.php';
?>

<div class="container">
    <div class="profile-header">
        <div class="profile-avatar">
            <i class="fas fa-user-circle"></i>
        </div>
        <div>
            <h1><?= htmlspecialchars($user['name']) ?></h1>
            <p class="text-muted"><?= htmlspecialchars($user['email']) ?></p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="profile-grid">
        <!-- Profile Info -->
        <div class="profile-card">
            <h2><i class="fas fa-user"></i> Profile Information</h2>
            <form method="POST" action="" id="updateProfileForm">
                <div class="form-group">
                    <label for="experience">Years of Experience</label>
                    <input type="number" id="experience" name="experience" class="form-control" 
                           min="0" max="50" value="<?= $user['experience_years'] ?>" required>
                </div>
                <button type="submit" name="update_profile" id="updateProfileBtn" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </form>
        </div>

        <!-- Add Skill -->
        <div class="profile-card">
            <h2><i class="fas fa-plus-circle"></i> Add New Skill</h2>
            <form method="POST" action="" id="addSkillForm">
                <div class="form-group">
                    <label for="skill_name">Skill Name</label>
                    <input type="text" id="skill_name" name="skill_name" class="form-control" 
                           placeholder="e.g., PHP, JavaScript, MySQL" required>
                </div>
                <div class="form-group">
                    <label for="proficiency">Proficiency Level (1-10)</label>
                    <input type="range" id="proficiency" name="proficiency" class="form-range" 
                           min="1" max="10" value="5" oninput="document.getElementById('profValue').textContent = this.value">
                    <div class="proficiency-value">
                        <span id="profValue">5</span>/10
                    </div>
                </div>
                <button type="submit" name="add_skill" id="addSkillBtn" class="btn btn-success">
                    <i class="fas fa-plus"></i> Add Skill
                </button>
            </form>

            <div class="suggested-skills">
                <h3>Quick Add Popular Skills:</h3>
                <?php foreach ($suggestedSkills as $category => $skillList): ?>
                    <div class="skill-category">
                        <strong><?= $category ?>:</strong>
                        <?php foreach ($skillList as $sugSkill): ?>
                            <button type="button" class="quick-add-skill" 
                                    onclick="document.getElementById('skill_name').value='<?= $sugSkill ?>'">
                                <?= $sugSkill ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Current Skills -->
    <div class="profile-card">
        <h2><i class="fas fa-list"></i> Your Skills (<?= count($skills) ?>)</h2>
        <?php if (count($skills) > 0): ?>
            <div class="skills-list">
                <?php foreach ($skills as $skill): ?>
                    <div class="skill-item">
                        <div class="skill-info">
                            <span class="skill-name"><?= htmlspecialchars($skill['skill_name']) ?></span>
                            <div class="skill-progress">
                                <div class="skill-progress-bar" 
                                     style="width: <?= ($skill['proficiency_level'] * 10) ?>%">
                                </div>
                            </div>
                            <span class="skill-level"><?= $skill['proficiency_level'] ?>/10</span>
                        </div>
                  <a href="?delete_skill=<?= $skill['id'] ?>" class="btn-delete" 
                      title="Remove skill">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No skills added yet. Add your first skill to get started!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- UI Modal for interactive messages -->
<div id="uiModal" class="ui-modal" aria-hidden="true" role="dialog" aria-labelledby="uiModalTitle">
    <div class="ui-modal-content">
        <div class="ui-modal-body">
            <div id="uiModalIcon" class="ui-modal-icon"></div>
            <h3 id="uiModalTitle">Working...</h3>
            <p id="uiModalMessage">Please wait while we update your profile.</p>
        </div>
        <div class="ui-modal-actions">
            <button id="uiModalConfirm" class="btn btn-danger" style="display:none;margin-right:8px;">Confirm</button>
            <button id="uiModalClose" class="btn btn-secondary">Close</button>
        </div>
    </div>
</div>