<?php
// admin/analytics.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('admin');

// 1. Total Conversations
$stmt = $pdo->query("SELECT COUNT(*) FROM chat_sessions");
$totalSessions = $stmt->fetchColumn() ?: 0;

// 2. Total Questions Asked
$stmt = $pdo->query("SELECT COUNT(*) FROM chat_messages WHERE role = 'user'");
$totalQuestions = $stmt->fetchColumn() ?: 0;

// 3. Average AI Latency
$stmt = $pdo->query("SELECT AVG(latency_ms) FROM chat_messages WHERE role = 'assistant' AND latency_ms > 0");
$avgLatency = round($stmt->fetchColumn() ?: 0);

// 4. Feedback Stats
$stmt = $pdo->query("
    SELECT 
        SUM(CASE WHEN feedback = 1 THEN 1 ELSE 0 END) as upvotes,
        SUM(CASE WHEN feedback = -1 THEN 1 ELSE 0 END) as downvotes
    FROM chat_messages WHERE role = 'assistant'
");
$feedback = $stmt->fetch();
$upvotes = $feedback['upvotes'] ?? 0;
$downvotes = $feedback['downvotes'] ?? 0;

// 5. Unanswered / Ambiguous Queries (Downvoted or System Errors)
$stmt = $pdo->query("
    SELECT u.content as question, a.content as answer, a.created_at
    FROM chat_messages a
    JOIN chat_messages u ON a.session_id = u.session_id AND u.id = (
        SELECT id FROM chat_messages WHERE session_id = a.session_id AND role = 'user' AND id < a.id ORDER BY id DESC LIMIT 1
    )
    WHERE a.role = 'assistant' AND (a.feedback = -1 OR a.content LIKE '%couldn\\'t find verified information%')
    ORDER BY a.created_at DESC
    LIMIT 20
");
$unanswered = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>AI & Chatbot Analytics</h2>
        <p class="text-muted">Monitor CampusAI usage, provider performance, and student feedback.</p>
    </div>
</div>

<!-- Metrics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">Total Conversations</h5>
                <h2 class="display-5 fw-bold mb-0"><?= number_format($totalSessions) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">Total Questions</h5>
                <h2 class="display-5 fw-bold mb-0"><?= number_format($totalQuestions) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-dark bg-warning shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">Avg Latency (AI)</h5>
                <h2 class="display-5 fw-bold mb-0"><?= number_format($avgLatency) ?> ms</h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title">User Feedback</h5>
                <div class="d-flex align-items-center mt-2">
                    <span class="fs-4 me-3"><i class="bi bi-hand-thumbs-up-fill text-white"></i> <?= $upvotes ?></span>
                    <span class="fs-4"><i class="bi bi-hand-thumbs-down-fill text-danger"></i> <?= $downvotes ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Unanswered Questions -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Knowledge Gaps (Unanswered or Downvoted Queries)</h5>
                <span class="badge bg-secondary">Last 20</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>User Question</th>
                                <th>AI Response Snippet</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($unanswered): ?>
                                <?php foreach ($unanswered as $row): ?>
                                    <tr>
                                        <td class="small text-muted" style="white-space: nowrap;"><?= date('M j, Y H:i', strtotime($row['created_at'])) ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($row['question']) ?></td>
                                        <td class="small text-muted text-truncate" style="max-width: 300px;">
                                            <?= htmlspecialchars(substr($row['answer'], 0, 100)) ?>...
                                        </td>
                                        <td>
                                            <a href="documents.php" class="btn btn-sm btn-outline-primary">Add Document</a>
                                            <a href="faqs.php" class="btn btn-sm btn-outline-success">Add FAQ</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        No knowledge gaps detected. The AI is handling queries successfully.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
