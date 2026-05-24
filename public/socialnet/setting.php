<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$accountId = (int) $_SESSION['account_id'];
$errors = [];
$success = false;
$description = '';
$stmt = $pdo->prepare('SELECT description FROM account WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $accountId]);
$account = $stmt->fetch();

if ($account) {
    $description = $account['description'] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');

    if (mb_strlen($description) > 1000) {
        $errors[] = 'Description must be 1000 characters or fewer.';
    }

    if (empty($errors)) {
        $update = $pdo->prepare('UPDATE account SET description = :description WHERE id = :id');
        $update->execute([
            'description' => $description,
            'id' => $accountId,
        ]);

        $success = true;
    }
}

$stmt = $pdo->prepare('SELECT description FROM account WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $accountId]);
$account = $stmt->fetch();
if ($account) {
    $description = $account['description'] ?? '';
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings - SocialNet</title>
    <link rel="stylesheet" href="/css/setting.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <!-- Settings Header -->
        <div class="settings-header">
            <h1>⚙️ Profile Settings</h1>
            <p>Customize your profile and share your story with the community</p>
        </div>

        <!-- Settings Content -->
        <div class="settings-content">
            <!-- Success Message -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <div class="alert-icon">✓</div>
                    <div class="alert-content">
                        <div class="alert-title">Success!</div>
                        <div>Your profile bio has been updated successfully.</div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-content">
                        <div class="alert-title">Please fix the errors:</div>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Settings Form -->
            <form method="post" action="">
                <div class="form-section">
                    <div class="form-group">
                        <label for="description" class="form-label">
                            <span class="form-label-icon">📝</span>
                            Bio / About Me
                        </label>
                        <div class="form-description">
                            Write a brief bio about yourself. This will be displayed on your profile for other users to see.
                        </div>
                        <textarea
                            id="description"
                            name="description"
                            placeholder="Tell us about yourself... (max 1000 characters)"
                            onkeyup="updateCharCounter()"><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <div class="char-counter">
                            <span>Maximum 1000 characters</span>
                            <span class="char-count" id="charCount">
                                <span id="currentChars">0</span>/1000
                            </span>
                        </div>
                    </div>

                    <div class="info-box">
                        <h3>💡 Tips</h3>
                        <p>Make your bio interesting! Share your interests, profession, or what makes you unique. This helps other members connect with you better.</p>
                    </div>

                    <div class="info-box">
                        <h3>🧪 ATT-2 Lab Target</h3>
                        <p>This page is the vulnerable bio-update endpoint used in the ATT-2 CSRF lab. It currently accepts authenticated <code>POST</code> requests without checking a CSRF token.</p>
                    </div>

                    <div class="info-box">
                        <h3>🧪 ATT-6 Injection Point</h3>
                        <p>This same bio field is also the stored input used in the ATT-6 walkthrough. Save profile content here, then open the ATT-6 page to compare vulnerable raw rendering against the encoded fixed output path.</p>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span>💾</span>
                            Save Changes
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/profile.php'">
                            <span>👁️</span>
                            Preview Profile
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/profile-reward.php'">
                            <span>🎁</span>
                            Open ATT-2 Lure
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/xss-lab.php'">
                            <span>🛡️</span>
                            Open ATT-6 Walkthrough
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/setting-lab.php?mode=vuln'">
                            <span>🧪</span>
                            Open ATT-3 Lab
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateCharCounter() {
            const textarea = document.getElementById('description');
            const charCount = document.getElementById('currentChars');
            const charCountElement = document.getElementById('charCount');
            const length = textarea.value.length;

            charCount.textContent = length;

            // Update color based on character count
            charCountElement.classList.remove('warning', 'danger');
            if (length > 900) {
                charCountElement.classList.add('danger');
            } else if (length > 700) {
                charCountElement.classList.add('warning');
            }

            // Disable submit if exceeds limit
            if (length > 1000) {
                textarea.value = textarea.value.substring(0, 1000);
                charCount.textContent = '1000';
                charCountElement.classList.add('danger');
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCharCounter();
        });

    </script>
</body>
</html>
