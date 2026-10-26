<?php
// student/study_assistant.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('student');

// Verify student is Computer Engineering
$stmt = $pdo->prepare("SELECT d.code, d.name FROM students s JOIN courses c ON s.course_id = c.id JOIN departments d ON c.department_id = d.id WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$deptInfo = $stmt->fetch();
$deptCode = $deptInfo['code'] ?? '';
$deptName = $deptInfo['name'] ?? '';

if ($deptCode !== 'CE' && stripos($deptName, 'Computer') === false && $deptCode !== '9247494') {
    // For now, allow access but show warning, or restrict. The prompt says "exclusively for Computer Engineering students".
    $error = "The AI Study Assistant is currently available exclusively for Computer Engineering students.";
}

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-robot text-primary"></i> AI Study Assistant</h2>
        <p class="text-muted">Your personal Computer Engineering tutor and study companion.</p>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php else: ?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Syllabus Context</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Year & Semester</label>
                    <select id="sel-semester" class="form-select">
                        <option value="">Select Semester...</option>
                        <optgroup label="First Year">
                            <option value="1">Semester 1</option>
                            <option value="2">Semester 2</option>
                        </optgroup>
                        <optgroup label="Second Year">
                            <option value="3">Semester 3</option>
                            <option value="4">Semester 4</option>
                        </optgroup>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Subject</label>
                    <select id="sel-subject" class="form-select" disabled>
                        <option value="">Select Subject...</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Unit</label>
                    <select id="sel-unit" class="form-select" disabled>
                        <option value="">Select Unit...</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Topic</label>
                    <select id="sel-topic" class="form-select" disabled>
                        <option value="">Select Topic...</option>
                    </select>
                </div>
                
                <div id="empty-state" class="alert alert-info mt-3" style="display:none;">
                    <small>No syllabus configured for this selection. Please contact your administrator.</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">AI Actions</h5>
                <span class="badge bg-primary">Powered by CampusAI</span>
            </div>
            <div class="card-body d-flex flex-column">
                
                <div class="mb-3 d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-primary ai-action" data-action="tutor" disabled><i class="bi bi-person-check"></i> AI Tutor</button>
                    <button class="btn btn-outline-success ai-action" data-action="notes" disabled><i class="bi bi-journal-text"></i> Generate Notes</button>
                    <button class="btn btn-outline-info ai-action" data-action="explainer" disabled><i class="bi bi-lightbulb"></i> Step-by-Step Explainer</button>
                    <button class="btn btn-outline-warning ai-action" data-action="numerical" disabled><i class="bi bi-calculator"></i> Numerical Solver</button>
                    <button class="btn btn-outline-secondary ai-action" data-action="mcq" disabled><i class="bi bi-ui-checks"></i> Generate MCQs</button>
                    <button class="btn btn-outline-danger ai-action" data-action="exam_practice" disabled><i class="bi bi-file-earmark-text"></i> Exam Practice</button>
                    <button class="btn btn-outline-dark ai-action" data-action="pdf_assistant" disabled><i class="bi bi-file-pdf"></i> Material Q&A</button>
                </div>

                <div class="mb-3" id="question-box" style="display: none;">
                    <label class="form-label">Ask a specific question (Optional for Notes/MCQs/Exam Practice):</label>
                    <textarea id="custom-question" class="form-control" rows="2" placeholder="e.g. How does a bubble sort work in this context?"></textarea>
                </div>

                <div id="loading" class="text-center my-4" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">AI is generating response...</p>
                </div>

                <div class="flex-grow-1 border rounded p-3 bg-light" id="ai-response-container" style="overflow-y: auto; min-height: 300px;">
                    <div class="text-muted text-center mt-5">
                        <i class="bi bi-cpu display-4"></i>
                        <p class="mt-3">Select a topic and an action above to start studying!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const selSem = document.getElementById('sel-semester');
    const selSub = document.getElementById('sel-subject');
    const selUnit = document.getElementById('sel-unit');
    const selTopic = document.getElementById('sel-topic');
    const emptyState = document.getElementById('empty-state');
    const aiButtons = document.querySelectorAll('.ai-action');
    const questionBox = document.getElementById('question-box');
    const customQuestion = document.getElementById('custom-question');
    const responseContainer = document.getElementById('ai-response-container');
    const loading = document.getElementById('loading');
    
    function resetSelect(sel, defaultText) {
        sel.innerHTML = `<option value="">${defaultText}</option>`;
        sel.disabled = true;
    }
    
    function enableButtons(enable) {
        aiButtons.forEach(btn => btn.disabled = !enable);
        questionBox.style.display = enable ? 'block' : 'none';
    }

    selSem.addEventListener('change', async () => {
        resetSelect(selSub, 'Select Subject...');
        resetSelect(selUnit, 'Select Unit...');
        resetSelect(selTopic, 'Select Topic...');
        enableButtons(false);
        emptyState.style.display = 'none';
        
        if (!selSem.value) return;
        
        const res = await fetch(`/api/study_data.php?type=subjects&semester=${selSem.value}`);
        const data = await res.json();
        if (data.length === 0) {
            emptyState.style.display = 'block';
        } else {
            data.forEach(s => {
                selSub.innerHTML += `<option value="${s.id}">${s.subject_code} - ${s.subject_name}</option>`;
            });
            selSub.disabled = false;
        }
    });

    selSub.addEventListener('change', async () => {
        resetSelect(selUnit, 'Select Unit...');
        resetSelect(selTopic, 'Select Topic...');
        enableButtons(selSub.value !== '');
        
        if (!selSub.value) return;
        
        const res = await fetch(`/api/study_data.php?type=units&subject_id=${selSub.value}`);
        const data = await res.json();
        if (data.length > 0) {
            data.forEach(u => {
                selUnit.innerHTML += `<option value="${u.id}">Unit ${u.unit_number}: ${u.unit_name}</option>`;
            });
            selUnit.disabled = false;
        }
    });

    selUnit.addEventListener('change', async () => {
        resetSelect(selTopic, 'Select Topic...');
        
        if (!selUnit.value) return;
        
        const res = await fetch(`/api/study_data.php?type=topics&unit_id=${selUnit.value}`);
        const data = await res.json();
        if (data.length > 0) {
            data.forEach(t => {
                selTopic.innerHTML += `<option value="${t.id}">${t.topic_name}</option>`;
            });
            selTopic.disabled = false;
        }
    });

    selTopic.addEventListener('change', () => {
        // Buttons remain enabled as long as subject is selected, but topic gives better context.
    });

    aiButtons.forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!selSub.value) return;
            
            const action = btn.getAttribute('data-action');
            const topicId = selTopic.value || null;
            const subjectId = selSub.value;
            const question = customQuestion.value.trim();
            
            if (action === 'pdf_assistant' && !question && !topicId) {
                alert("Please select a topic and ask a question to search the materials.");
                return;
            }

            responseContainer.innerHTML = '';
            loading.style.display = 'block';
            
            try {
                const response = await fetch('/api/study_assistant_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action, topic_id: topicId, subject_id: subjectId, question })
                });
                
                const data = await response.json();
                loading.style.display = 'none';
                
                if (data.error) {
                    responseContainer.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
                } else if (data.reply) {
                    let formatted = data.reply
                        .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                        .replace(/\n/g, '<br>');
                    responseContainer.innerHTML = `<div class="p-2">${formatted}</div>`;
                }
            } catch (err) {
                loading.style.display = 'none';
                responseContainer.innerHTML = `<div class="alert alert-danger">Network Error: Failed to contact AI backend.</div>`;
            }
        });
    });
});
</script>

<?php endif; ?>
<?php require_once '../includes/footer.php'; ?>
