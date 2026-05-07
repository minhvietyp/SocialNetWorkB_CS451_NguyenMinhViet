<?php
session_start();
require __DIR__ . '/../../includes/db.php';

$errors = [];
$success = false;
$username = '';
$fullname = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $description = trim($_POST['description'] ?? '');

    if ($username === '') {
        $errors[] = 'Username is required.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $errors[] = 'Username must be 3-50 characters and may contain letters, numbers, dot, underscore, or hyphen.';
    }

    if ($fullname === '') {
        $errors[] = 'Full name is required.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        // Check username uniqueness
        $stmt = $pdo->prepare('SELECT id FROM account WHERE username = :username');
        $stmt->execute(['username' => $username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO account (username, fullname, password, description) VALUES (:username, :fullname, :password, :description)');
            try {
                $ins->execute([
                    'username' => $username,
                    'fullname' => $fullname,
                    'password' => $hash,
                    'description' => $description,
                ]);
                $success = true;
                // clear form values
                $username = $fullname = $description = '';
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Create New User</title>
    <style>body{font-family:Arial,Helvetica,sans-serif;max-width:700px;margin:24px auto;padding:0 12px}label{display:block;margin-top:12px}input,textarea{width:100%;padding:8px;box-sizing:border-box}</style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>
    
    <h1>Create New User</h1>

    <?php if ($success): ?>
        <div style="padding:12px;background:#e6ffed;border:1px solid #8fd19e;margin-bottom:12px">User created successfully. <a href="/socialnet/signin.php">Sign in</a></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div style="padding:12px;background:#ffecec;border:1px solid #f1a0a0;margin-bottom:12px">
            <strong>Errors:</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <label for="username">Username</label>
        <input id="username" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>" required>

        <label for="fullname">Full Name</label>
        <input id="fullname" name="fullname" value="<?php echo htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8'); ?>" required>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>

        <label for="confirm_password">Confirm Password</label>
        <input id="confirm_password" name="confirm_password" type="password" required>

        <label for="description">Description (optional)</label>
        <textarea id="description" name="description" rows="4"><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></textarea>

        <div style="margin-top:12px">
            <button type="submit">Create User</button>
        </div>
    </form>
</body>
</html>
