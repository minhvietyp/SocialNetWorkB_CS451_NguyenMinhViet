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
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings - SocialNet</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: #f8fafc;
            color: #334155;
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }

        .settings-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 50px 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
            text-align: center;
        }

        .settings-header h1 {
            margin: 0 0 10px 0;
            font-size: 2.5rem;
            font-weight: 700;
        }

        .settings-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .settings-content {
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .form-section {
            display: grid;
            gap: 30px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-label-icon {
            font-size: 1.3rem;
        }

        .form-description {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 15px;
            padding: 10px 15px;
            background: #f8fafc;
            border-left: 3px solid #667eea;
            border-radius: 6px;
        }

        textarea {
            width: 100%;
            min-height: 200px;
            padding: 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Segoe UI', sans-serif;
            font-size: 1rem;
            color: #334155;
            resize: vertical;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        textarea:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea::placeholder {
            color: #94a3b8;
        }

        .char-counter {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
            font-size: 0.85rem;
            color: #64748b;
        }

        .char-count {
            background: #f1f5f9;
            padding: 4px 12px;
            border-radius: 6px;
            font-weight: 500;
        }

        .char-count.warning {
            background: #fef08a;
            color: #854d0e;
        }

        .char-count.danger {
            background: #fee2e2;
            color: #dc2626;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid #e2e8f0;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            flex: 1;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            flex: 1;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
            border-color: #cbd5e1;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            animation: slideDown 0.3s ease-out;
        }

        .alert-icon {
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .alert-content {
            flex: 1;
        }

        .alert-title {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border: 1px solid #6ee7b7;
            color: #065f46;
        }

        .alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 1px solid #fca5a5;
            color: #991b1b;
        }

        .alert-error ul {
            margin: 8px 0 0 0;
            padding-left: 20px;
        }

        .alert-error li {
            margin-bottom: 4px;
        }

        .info-box {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-left: 4px solid #0284c7;
            padding: 20px;
            border-radius: 10px;
            margin-top: 25px;
        }

        .info-box h3 {
            margin: 0 0 10px 0;
            color: #0c4a6e;
            font-size: 1rem;
        }

        .info-box p {
            margin: 0;
            color: #075985;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        @media (max-width: 768px) {
            .settings-header {
                padding: 35px 25px;
            }

            .settings-header h1 {
                font-size: 2rem;
            }

            .settings-content {
                padding: 25px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 15px;
            }

            .settings-header {
                padding: 25px 20px;
            }

            .settings-header h1 {
                font-size: 1.6rem;
            }

            .settings-content {
                padding: 20px;
            }

            textarea {
                min-height: 150px;
                font-size: 16px;
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .settings-content {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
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