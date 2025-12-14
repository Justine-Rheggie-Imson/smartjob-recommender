<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

$userId = $_SESSION['user_id'];

// Display timezone for saved timestamps (adjust to your local timezone)
$displayTz = new DateTimeZone('Asia/Manila');


// handle AJAX count
if (isset($_GET['action']) && $_GET['action'] === 'count') {
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM saved_jobs WHERE user_id = ?");
    try {
        $stmt->execute([$userId]);
        $count = $stmt->fetch()['c'] ?? 0;
    } catch (Exception $e) {
        $count = 0;
    }
    header('Content-Type: application/json');
    echo json_encode(['count' => (int)$count]);
    exit;
}

// handle POST actions (save/remove)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // ensure table exists
    $conn->exec("CREATE TABLE IF NOT EXISTS saved_jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        job_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_saved (user_id, job_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    if ($action === 'save') {
        $jobId = intval($_POST['job_id'] ?? 0);
        if ($jobId <= 0) {
            $resp = ['success' => false, 'message' => 'Invalid job id'];
            header('Content-Type: application/json'); echo json_encode($resp); exit;
        }
        // check exists
        $stmt = $conn->prepare("SELECT id FROM saved_jobs WHERE user_id = ? AND job_id = ?");
        $stmt->execute([$userId, $jobId]);
        if ($stmt->fetch()) {
            $resp = ['success' => false, 'message' => 'Already saved'];
            header('Content-Type: application/json'); echo json_encode($resp); exit;
        }
        $stmt = $conn->prepare("INSERT INTO saved_jobs (user_id, job_id) VALUES (?, ?)");
        try {
            $stmt->execute([$userId, $jobId]);
            $resp = ['success' => true, 'message' => 'Job saved'];
        } catch (Exception $e) {
            $resp = ['success' => false, 'message' => 'Unable to save'];
        }
        header('Content-Type: application/json'); echo json_encode($resp); exit;
    }

    if ($action === 'remove') {
        $jobId = intval($_POST['job_id'] ?? 0);
        if ($jobId <= 0) {
            $resp = ['success' => false, 'message' => 'Invalid job id'];
            header('Content-Type: application/json'); echo json_encode($resp); exit;
        }
        $stmt = $conn->prepare("DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?");
        try {
            $stmt->execute([$userId, $jobId]);
            $resp = ['success' => true, 'message' => 'Removed'];
        } catch (Exception $e) {
            $resp = ['success' => false, 'message' => 'Unable to remove'];
        }
        // if AJAX
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json'); echo json_encode($resp); exit;
        }
        // otherwise redirect back
        header('Location: saved_jobs.php'); exit;
    }
}

// Show saved jobs management page
include 'includes/header.php';

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$stmt = $conn->prepare("SELECT sj.job_id, sj.created_at, j.* FROM saved_jobs sj
    LEFT JOIN jobs j ON j.id = sj.job_id
    WHERE sj.user_id = ?
    ORDER BY sj.created_at DESC
    LIMIT ? OFFSET ?");
$stmt->bindValue(1, $userId, PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$saved = $stmt->fetchAll();

$countStmt = $conn->prepare("SELECT COUNT(*) as c FROM saved_jobs WHERE user_id = ?");
$countStmt->execute([$userId]);
$total = $countStmt->fetch()['c'] ?? 0;
$pages = max(1, ceil($total / $limit));
?>
<div class="container">
    <div class="page-header">
        <h1><i class="fas fa-bookmark"></i> Saved Jobs</h1>
        <p class="text-muted">Manage jobs you've saved — remove or view details.</p>
    </div>

    <?php if (count($saved) === 0): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>No saved jobs</h3>
            <p>Save jobs from the recommendations page to see them here.</p>
            <a href="recommendations.php" class="btn btn-primary">Browse recommendations</a>
        </div>
    <?php else: ?>
        <div class="saved-list">
            <?php foreach ($saved as $s): ?>
                <div class="job-card saved">
                    <div class="job-header">
                        <div>
                            <h3 class="job-title"><?= htmlspecialchars($s['title']) ?></h3>
                            <p class="job-company"><?= htmlspecialchars($s['company']) ?></p>
                        </div>
                        <div class="saved-meta text-muted">Saved on <?php
                            try {
                                $ts = $s['created_at'] ?? null;
                                if ($ts) {
                                    // assume DB stores UTC timestamps; convert to display timezone
                                    $dt = new DateTime($ts, new DateTimeZone('UTC'));
                                    $dt->setTimezone($displayTz);
                                    // show only the date (no time)
                                    echo htmlspecialchars($dt->format('Y-m-d'));
                                } else {
                                    echo htmlspecialchars($ts);
                                }
                            } catch (Exception $e) {
                                echo htmlspecialchars($s['created_at']);
                            }
                        ?></div>
                    </div>
                    <p class="job-description truncated" title="<?= htmlspecialchars($s['description']) ?>"><?= htmlspecialchars($s['description']) ?></p>
                    <div class="job-actions">
                        <?php
                        // determine which recommendations page this job appears on (based on saved recommendations ordering)
                        $pageForJob = 1;
                        try {
                            $scoreStmt = $conn->prepare("SELECT match_score FROM recommendations WHERE user_id = ? AND job_id = ? LIMIT 1");
                            $scoreStmt->execute([$userId, $s['job_id']]);
                            $row = $scoreStmt->fetch();
                            if ($row && isset($row['match_score'])) {
                                $score = floatval($row['match_score']);
                                $countStmt = $conn->prepare("SELECT COUNT(*) as c FROM recommendations WHERE user_id = ? AND match_score > ?");
                                $countStmt->execute([$userId, $score]);
                                $higher = intval($countStmt->fetch()['c'] ?? 0);
                                $rank = $higher + 1;
                                $perPage = 10; // must match recommendations.php perPage
                                $pageForJob = max(1, (int)ceil($rank / $perPage));
                            }
                        } catch (Exception $e) {
                            $pageForJob = 1;
                        }
                        ?>
                        <a href="recommendations.php?page=<?= $pageForJob ?>#job-<?= $s['job_id'] ?>" class="btn btn-info btn-view" aria-label="View job <?= htmlspecialchars($s['title']) ?>">
                            <i class="fas fa-eye"></i>
                            <span class="btn-text">View</span>
                        </a>

                        <form method="POST" class="saved-remove-form" data-job-id="<?= $s['job_id'] ?>">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="job_id" value="<?= $s['job_id'] ?>">
                            <button type="submit" class="btn btn-danger saved-remove-btn" data-job-id="<?= $s['job_id'] ?>">
                                <i class="fas fa-trash"></i>
                                <span class="btn-text">Remove</span>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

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
</div>

<?php include 'includes/footer.php';
