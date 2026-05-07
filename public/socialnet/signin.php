<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (isset($_SESSION['account_id'])) {
    header('Location: /socialnet/index.php');
    exit;
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Username and password are required.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, fullname, password FROM account WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $account = $stmt->fetch();

        if ($account && password_verify($password, $account['password'])) {
            session_regenerate_id(true);
            $_SESSION['account_id'] = $account['id'];
            $_SESSION['username'] = $account['username'];
            $_SESSION['fullname'] = $account['fullname'];

            header('Location: /socialnet/index.php');
            exit;
        }

        $errors[] = 'Invalid username or password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In - SocialNet</title>
    <link rel="stylesheet" href="/css/signin.css">
</head>
<body>
    <div class="signin-container">
        <div class="signin-card">
            <div class="header">
                <div class="logo">🔗 SocialNet</div>
                <p class="subtitle">Connect with friends and family</p>
            </div>

            <div class="form-container">
                <h1 class="signin-title">Welcome Back</h1>

                <?php if (!empty($errors)): ?>
                    <div class="error-message">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-wrapper">
                            <span class="input-icon">👤</span>
                            <input id="username" name="username" type="text"
                                   value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Enter your username"
                                   autocomplete="username" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <span class="input-icon">🔒</span>
                            <input id="password" name="password" type="password"
                                   placeholder="Enter your password"
                                   autocomplete="current-password" required>
                        </div>
                    </div>

                    <button type="submit" class="signin-btn">Sign In</button>
                </form>

                <div class="divider">
                    <span>or</span>
                </div>

                <div class="hint">
                    <p class="signup-prompt">Don't have an account?</p>
                    <a href="/admin/newuser.php" class="admin-link">Create Account (Admin)</a>
                </div>

                <div class="hint">
                    <small>Use an account created from the admin panel to sign in.</small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
