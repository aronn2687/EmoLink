<?php
// /public/topics.php
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/auth.php';

require_login();
$user_id = get_current_user_id();

$family_id = $_GET['family_id'] ?? ($_POST['family_id'] ?? null);

if (!$family_id) {
    http_response_code(400);
    die('Family ID required. Please navigate from the dashboard.');
}

// Guard: verify membership
$membership = require_family_member($pdo, $family_id, $user_id);

$error = '';
$empty_msg = '';
$is_loading = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate') {
    // Make synchronous cURL request
    $ch = curl_init('http://127.0.0.1:8001/generate-topics');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['family_id' => (int)$family_id]));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        $error = "AI service offline — start it with uvicorn (Error: $curl_error)";
    } else {
        $result = json_decode($response, true);
        if (!$result) {
            $error = 'Invalid JSON response from AI service.';
        } else if ($result['status'] === 'empty') {
            $empty_msg = $result['message'];
        } else if ($result['status'] === 'error') {
            $error = 'AI Service Error: ' . htmlspecialchars($result['message']);
        } else if ($result['status'] === 'ok') {
            award_family_points($pdo, $family_id, 5);
        }
    }
    
    // If it's an AJAX fetch request, return JSON so JS can handle it
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => !$error && !$empty_msg,
            'error' => $error,
            'empty_msg' => $empty_msg
        ]);
        exit;
    }
}

// Always fetch the latest topics and summary from DB
$stmt = $pdo->prepare("SELECT topic_text, based_on, created_at FROM ai_topics WHERE family_id = ? ORDER BY created_at DESC LIMIT 3");
$stmt->execute([$family_id]);
$topics_from_db = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT summary FROM ai_context WHERE family_id = ?");
$stmt->execute([$family_id]);
$context = $stmt->fetch();
$summary = $context ? $context['summary'] : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Family Topics - EmoLink</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .topic-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-left: 4px solid var(--primary-color);
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .topic-text {
            font-size: 1.125rem;
            font-weight: 500;
            color: var(--text-main);
            margin-bottom: 0.5rem;
        }
        .based-on {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-style: italic;
        }
        .summary-box {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
            color: #166534;
        }
        .spinner {
            border: 3px solid rgba(255,255,255,0.3);
            border-top: 3px solid #fff;
            border-radius: 50%;
            width: 16px;
            height: 16px;
            animation: spin 1s linear infinite;
            display: inline-block;
            vertical-align: middle;
            margin-left: 8px;
            display: none;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Family Topics</h2>
            <a href="dashboard.php" class="btn btn-outline" style="width: auto;">&larr; Dashboard</a>
        </div>

        <?php if ($error): ?>
            <div class="error-msg"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($empty_msg): ?>
            <div class="card mb-4">
                <h3 style="color: var(--text-main); margin-bottom: 0.5rem;">Not quite ready...</h3>
                <p><?= htmlspecialchars($empty_msg) ?></p>
                <a href="checkin.php?family_id=<?= $family_id ?>" class="btn mt-3" style="max-width: 200px;">Add Check-in</a>
            </div>
        <?php endif; ?>

        <form method="POST" style="margin-bottom: 2rem;" id="generate-form">
            <input type="hidden" name="action" value="generate">
            <input type="hidden" name="family_id" value="<?= htmlspecialchars($family_id) ?>">
            <button type="submit" id="generate-btn" style="max-width: 300px; padding: 1rem; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <span>Generate Fresh Topics</span>
                <span class="spinner" id="spinner"></span>
            </button>
            <p class="text-muted mt-3" style="font-size: 0.875rem;" id="loading-text">(This may take a few seconds while the AI thinks)</p>
        </form>

        <?php if ($summary): ?>
            <div class="summary-box">
                <strong>AI Context Summary:</strong><br>
                <?= htmlspecialchars($summary) ?>
            </div>
        <?php endif; ?>

        <?php if ($topics_from_db): ?>
            <h3>Recent Topics</h3>
            <div class="mt-4">
                <?php foreach ($topics_from_db as $topic): ?>
                    <div class="topic-card">
                        <div class="topic-text">"<?= htmlspecialchars($topic['topic_text']) ?>"</div>
                        <?php if ($topic['based_on']): ?>
                            <div class="based-on">&mdash; <?= htmlspecialchars($topic['based_on']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted">No topics generated yet. Click the button above to get started.</p>
        <?php endif; ?>
    </div>
    
    <script>
        document.getElementById('generate-form').addEventListener('submit', function(e) {
            e.preventDefault(); // Stop standard sync submission
            
            const btn = document.getElementById('generate-btn');
            const spinner = document.getElementById('spinner');
            const text = btn.querySelector('span');
            
            // UI Loading state
            btn.style.pointerEvents = 'none';
            btn.style.opacity = '0.8';
            text.innerText = 'Thinking...';
            spinner.style.display = 'inline-block';
            
            // Build payload
            let formData = new FormData(this);
            formData.append('ajax', '1');
            
            // JS Fetch
            fetch('topics.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // Regardless of success/error, reload the page to let PHP render the UI
                // with the new DB state (or we could show the error via JS, but reloading is foolproof)
                if(data.error || data.empty_msg) {
                    // Instead of full SPA, gracefully fallback to submitting the form synchronously to render the error
                    this.submit();
                } else {
                    window.location.reload();
                }
            })
            .catch(err => {
                // Fallback to sync submit on network error
                this.submit();
            });
        });
    </script>
</body>
</html>
