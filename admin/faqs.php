<?php
// admin/faqs.php
require_once '../includes/auth.php';
require_once '../includes/admin_functions.php';
requireRole('admin');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_faq') {
        $question = trim($_POST['question']);
        $answer = trim($_POST['answer']);
        
        if ($question && $answer) {
            $stmt = $pdo->prepare("INSERT INTO faqs (question, answer) VALUES (?, ?)");
            if ($stmt->execute([$question, $answer])) {
                logAdminActivity($pdo, 'Created FAQ', 'faqs', $pdo->lastInsertId(), "Question: $question");
                $success = "FAQ added successfully. It is now available for the AI Chatbot knowledgebase.";
            } else {
                $error = "Failed to add FAQ.";
            }
        }
    }
}

$stmt = $pdo->query("SELECT * FROM faqs ORDER BY created_at DESC");
$faqs = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2>FAQ Management <span class="badge bg-info">AI Knowledgebase</span></h2>
        <p class="text-muted">Manage frequently asked questions. This data will be used by the CampusAI Assistant in Phase 4.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Add New FAQ</h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_faq">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Question</label>
                        <input type="text" name="question" class="form-control" placeholder="e.g. How do I apply for a bonafide certificate?" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Answer</label>
                        <textarea name="answer" class="form-control" rows="5" placeholder="Provide the verified, factual answer here..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Publish FAQ</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0">Published FAQs</h5>
            </div>
            <div class="card-body p-0">
                <div class="accordion accordion-flush" id="faqAccordion">
                    <?php if ($faqs): ?>
                        <?php foreach ($faqs as $faq): ?>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading<?= $faq['id'] ?>">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $faq['id'] ?>">
                                        <?= htmlspecialchars($faq['question']) ?>
                                    </button>
                                </h2>
                                <div id="collapse<?= $faq['id'] ?>" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body bg-light">
                                        <?= nl2br(htmlspecialchars($faq['answer'])) ?>
                                        <div class="mt-2 text-end">
                                            <small class="text-muted">Added: <?= date('M j, Y', strtotime($faq['created_at'])) ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted">No FAQs found. Add some to build the AI's knowledgebase.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
