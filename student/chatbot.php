<?php
// student/chatbot.php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireRole('student');

// Optionally load recent history
$sessionId = $_GET['session_id'] ?? null;
$messages = [];
$dbOnline = true;

try {
    if (!$sessionId) {
        $stmt = $pdo->prepare("SELECT id FROM chat_sessions WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $session = $stmt->fetch();
        if ($session) {
            $sessionId = $session['id'];
        }
    }
    
    if ($sessionId) {
        $stmt = $pdo->prepare("SELECT id, role, content, feedback FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC LIMIT 50");
        $stmt->execute([$sessionId]);
        $messages = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $dbOnline = false;
}

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-10 mx-auto">
        <div class="card shadow-sm chat-card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center p-3">
                <h5 class="mb-0"><i class="bi bi-robot me-2"></i> CampusAI Assistant</h5>
                <div>
                    <button id="new-chat" class="btn btn-sm btn-light text-primary me-2" aria-label="Start new chat"><i class="bi bi-plus-circle"></i> New Chat</button>
                    <span class="badge bg-light text-primary status-badge">Online</span>
                </div>
            </div>
            
            <div class="card-body p-0">
                <div class="chat-container p-4 bg-light" id="chat-window" style="height: 60vh; overflow-y: auto;" role="log" aria-live="polite">
                    <?php if (!$dbOnline): ?>
                        <div class="alert alert-warning m-3">
                            ⚠️ Database is currently offline. Chat history and personalized suggestions are disabled.
                        </div>
                    <?php endif; ?>
                    
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted my-4" id="empty-state">
                            <i class="bi bi-chat-square-dots display-1"></i>
                            <h4 class="mt-3">Ask anything about your college</h4>
                            <p>I can help you with fees, timetables, exams, and general questions.</p>
                        </div>
                        
                        <div class="chat-message assistant mb-3">
                            <div class="message-content bg-white border p-3 rounded shadow-sm d-inline-block">
                                Hello <?= htmlspecialchars($_SESSION['username']); ?>! I am your CampusAI assistant. How can I help you today?
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="chat-message <?= $msg['role'] ?> mb-3 text-<?= $msg['role'] == 'user' ? 'end' : 'start' ?>">
                                <div class="message-content <?= $msg['role'] == 'user' ? 'bg-primary text-white' : 'bg-white border' ?> p-3 rounded shadow-sm d-inline-block text-start position-relative" style="max-width: 80%;">
                                    <?= nl2br(htmlspecialchars($msg['content'])) ?>
                                    <?php if ($msg['role'] === 'assistant' && isset($msg['id'])): ?>
                                        <div class="mt-2 text-end">
                                            <button class="btn btn-sm text-muted feedback-btn" onclick="submitFeedback(this, <?= $msg['id'] ?>, 1)"><i class="bi bi-hand-thumbs-up<?= $msg['feedback'] == 1 ? '-fill' : '' ?>"></i></button>
                                            <button class="btn btn-sm text-muted feedback-btn" onclick="submitFeedback(this, <?= $msg['id'] ?>, -1)"><i class="bi bi-hand-thumbs-down<?= $msg['feedback'] == -1 ? '-fill' : '' ?>"></i></button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card-footer bg-white p-3 border-top-0">

                
                <div class="typing-indicator text-muted small mb-2 ms-2" id="typing-indicator" style="display: none;">
                    <i class="bi bi-three-dots"></i> CampusAI is thinking...
                </div>
                
                <form id="chat-form" class="d-flex align-items-center position-relative">
                    <button type="button" id="voice-btn" class="btn btn-light rounded-circle shadow-sm me-2" aria-label="Start voice input" title="Voice Input" style="width: 45px; height: 45px;">
                        <i class="bi bi-mic fs-5 text-secondary"></i>
                    </button>
                    
                    <div class="position-relative flex-grow-1">
                        <input type="text" id="chat-input" class="form-control form-control-lg pe-5 rounded-pill shadow-sm" placeholder="Message CampusAI or tap microphone..." required autocomplete="off" maxlength="1000" aria-label="Chat input">
                        <button type="submit" class="btn btn-primary rounded-circle position-absolute end-0 top-50 translate-middle-y me-1 shadow-sm" style="width: 40px; height: 40px; padding: 0;" aria-label="Send message">
                            <i class="bi bi-arrow-up-short fs-4"></i>
                        </button>
                    </div>
                </form>
                <div class="text-center mt-2 d-flex justify-content-center align-items-center gap-3">
                    <small class="text-muted">CampusAI can make mistakes. Check official notices.</small>
                    <div class="form-check form-switch d-inline-block m-0">
                        <input class="form-check-input" type="checkbox" id="tts-toggle" aria-label="Read answers aloud">
                        <label class="form-check-label small text-muted" for="tts-toggle">Read answers aloud</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    const chatWindow = document.getElementById('chat-window');
    const typingIndicator = document.getElementById('typing-indicator');
    const emptyState = document.getElementById('empty-state');
    const suggestedContainer = document.getElementById('suggested-questions');
    const voiceBtn = document.getElementById('voice-btn');
    const ttsToggle = document.getElementById('tts-toggle');
    
    let currentSessionId = <?= $sessionId ? json_encode($sessionId) : 'null' ?>;
    
    // Web Speech API for Speech Recognition
    let recognition = null;
    let isRecording = false;
    
    if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        recognition = new SpeechRecognition();
        recognition.continuous = false;
        recognition.interimResults = true;
        
        // Multi-language fallback (will use browser default or try to adapt)
        recognition.lang = 'en-US'; 
        
        recognition.onstart = () => {
            isRecording = true;
            voiceBtn.classList.replace('btn-light', 'btn-danger');
            voiceBtn.querySelector('i').classList.replace('text-secondary', 'text-white');
            chatInput.placeholder = "Listening...";
        };
        
        recognition.onresult = (event) => {
            let interimTranscript = '';
            let finalTranscript = '';
            for (let i = event.resultIndex; i < event.results.length; ++i) {
                if (event.results[i].isFinal) {
                    finalTranscript += event.results[i][0].transcript;
                } else {
                    interimTranscript += event.results[i][0].transcript;
                }
            }
            chatInput.value = finalTranscript || interimTranscript;
        };
        
        recognition.onerror = (event) => {
            console.error('Speech recognition error', event.error);
            stopRecording();
            if (event.error === 'not-allowed') {
                alert("Microphone permission denied. Please allow it in your browser settings.");
            }
        };
        
        recognition.onend = () => {
            stopRecording();
            if (chatInput.value.trim()) {
                chatInput.focus();
            }
        };
    } else {
        voiceBtn.style.display = 'none'; // Hide if unsupported
    }
    
    function stopRecording() {
        isRecording = false;
        voiceBtn.classList.replace('btn-danger', 'btn-light');
        voiceBtn.querySelector('i').classList.replace('text-white', 'text-secondary');
        chatInput.placeholder = "Message CampusAI or tap microphone...";
        if (recognition) recognition.stop();
    }
    
    voiceBtn.addEventListener('click', () => {
        if (!recognition) return;
        if (isRecording) {
            stopRecording();
        } else {
            chatInput.value = '';
            recognition.start();
        }
    });

    // Text-to-Speech implementation
    function speakText(text) {
        if (!ttsToggle.checked || !('speechSynthesis' in window)) return;
        
        // Strip markdown, URLs, and source citations to make it readable aloud
        let readableText = text.replace(/Source:.*?(\n|$)/g, '')
                               .replace(/https?:\/\/[^\s]+/g, 'link')
                               .replace(/[*#]/g, '')
                               .trim();
                               
        if (!readableText) return;

        window.speechSynthesis.cancel(); // Stop current speech
        const utterance = new SpeechSynthesisUtterance(readableText);
        window.speechSynthesis.speak(utterance);
    }

    // Scroll to bottom on load
    chatWindow.scrollTop = chatWindow.scrollHeight;

    function appendMessage(role, text, messageId = null) {
        if (emptyState) emptyState.style.display = 'none';
        
        const wrapperDiv = document.createElement('div');
        wrapperDiv.className = `chat-message ${role} mb-3 text-₹{role === 'user' ? 'end' : 'start'}`;
        
        const contentDiv = document.createElement('div');
        contentDiv.className = `message-content ${role === 'user' ? 'bg-primary text-white' : 'bg-white border text-dark'} p-3 rounded shadow-sm d-inline-block text-start position-relative`;
        contentDiv.style.maxWidth = '80%';
        contentDiv.style.whiteSpace = 'pre-wrap';
        
        // Convert basic markdown to HTML for better display
        let formattedText = text;
        if (role === 'assistant') {
            formattedText = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                                .replace(/\*(.*?)\*/g, '<em>$1</em>')
                                .replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" class="text-break">$1</a>');
        }
        
        contentDiv.innerHTML = formattedText;
        
        if (role === 'assistant' && messageId) {
            const feedbackDiv = document.createElement('div');
            feedbackDiv.className = 'mt-2 text-end';
            feedbackDiv.innerHTML = `
                <button class="btn btn-sm text-muted feedback-btn" onclick="submitFeedback(this, ${messageId}, 1)"><i class="bi bi-hand-thumbs-up"></i></button>
                <button class="btn btn-sm text-muted feedback-btn" onclick="submitFeedback(this, ${messageId}, -1)"><i class="bi bi-hand-thumbs-down"></i></button>
            `;
            contentDiv.appendChild(feedbackDiv);
        }
        
        wrapperDiv.appendChild(contentDiv);
        chatWindow.appendChild(wrapperDiv);
        chatWindow.scrollTop = chatWindow.scrollHeight;
        
        if (role === 'assistant') {
            speakText(text);
        }
    }

    window.submitFeedback = async function(btn, messageId, feedbackValue) {
        const parent = btn.parentElement;
        // visual indication
        parent.querySelectorAll('.feedback-btn').forEach(b => b.classList.add('disabled'));
        btn.querySelector('i').classList.add('text-primary', feedbackValue === 1 ? 'bi-hand-thumbs-up-fill' : 'bi-hand-thumbs-down-fill');
        btn.querySelector('i').classList.remove('bi-hand-thumbs-up', 'bi-hand-thumbs-down');
        
        try {
            await fetch('/api/chat_feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message_id: messageId, feedback: feedbackValue })
            });
        } catch (e) {
            console.error('Feedback failed', e);
        }
    };

    async function sendMessage(message) {
        if (!message) return;

        appendMessage('user', message);
        chatInput.value = '';
        typingIndicator.style.display = 'block';
        chatInput.disabled = true;
        voiceBtn.disabled = true;
        
        if (suggestedContainer) suggestedContainer.style.display = 'none';

        try {
            const response = await fetch('/api/chat.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: message, session_id: currentSessionId })
            });
            
            const data = await response.json();
            
            typingIndicator.style.display = 'none';
            chatInput.disabled = false;
            voiceBtn.disabled = false;
            chatInput.focus();
            
            if (data.session_id) {
                currentSessionId = data.session_id;
            }

            if (data.reply) {
                appendMessage('assistant', data.reply, data.message_id);
            } else if (data.error) {
                appendMessage('assistant', '⚠️ ' + data.error);
            }
        } catch (error) {
            typingIndicator.style.display = 'none';
            chatInput.disabled = false;
            voiceBtn.disabled = false;
            chatInput.focus();
            
            const retryBtn = document.createElement('button');
            retryBtn.className = 'btn btn-sm btn-outline-danger mt-2 d-block';
            retryBtn.textContent = 'Retry';
            retryBtn.onclick = () => sendMessage(message);
            
            const wrapperDiv = document.createElement('div');
            wrapperDiv.className = `chat-message assistant mb-3 text-start`;
            const contentDiv = document.createElement('div');
            contentDiv.className = `message-content bg-white border border-danger text-danger p-3 rounded shadow-sm d-inline-block text-start`;
            contentDiv.innerHTML = '⚠️ Network error. Could not reach CampusAI.';
            contentDiv.appendChild(retryBtn);
            
            wrapperDiv.appendChild(contentDiv);
            chatWindow.appendChild(wrapperDiv);
            chatWindow.scrollTop = chatWindow.scrollHeight;
        }
    }

    chatForm.addEventListener('submit', (e) => {
        e.preventDefault();
        sendMessage(chatInput.value.trim());
    });

    document.querySelectorAll('.suggestion-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            sendMessage(btn.textContent);
        });
    });

    document.getElementById('new-chat').addEventListener('click', () => {
        currentSessionId = null;
        chatWindow.innerHTML = `
            <div class="chat-message assistant mb-3 text-start">
                <div class="message-content bg-white border p-3 rounded shadow-sm d-inline-block">
                    Starting a new conversation. How can I help you today?
                </div>
            </div>
        `;
        if (suggestedContainer) suggestedContainer.style.display = 'flex';
        window.speechSynthesis.cancel();
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
