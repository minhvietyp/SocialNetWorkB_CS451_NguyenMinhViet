<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$currentAccountId = (int) $_SESSION['account_id'];
$accountsStmt = $pdo->query('SELECT id, username, fullname, description FROM account ORDER BY id ASC');
$accounts = $accountsStmt->fetchAll();
$discoverUsers = [];

foreach ($accounts as $index => $row) {
    if ((int) $row['id'] === $currentAccountId) {
        continue;
    }

    $row['owner_token'] = 'user' . ($index + 1);
    $discoverUsers[] = $row;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Discover - SocialNet</title>
    <link rel="stylesheet" href="/css/about.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <section class="about-header">
            <div class="about-header-content">
                <h1>Discover Members</h1>
                <p>Browse suggested profiles selected by the community.</p>
            </div>
        </section>

        <section class="about-card featured">
            <div class="card-title">
                <span class="card-title-icon">🌐</span>
                <h2>Trending Profiles</h2>
            </div>

            <?php if (empty($discoverUsers)): ?>
                <p>No other profiles are available yet. Create more users to demonstrate the authorization flaw.</p>
            <?php else: ?>
                <div class="features-grid">
                    <?php foreach ($discoverUsers as $user): ?>
                        <div class="feature-item">
                            <div class="feature-icon"><?php echo htmlspecialchars(substr($user['fullname'], 0, 1), ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="feature-name"><?php echo htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <div class="feature-desc">
                                Target username: @<?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?><br>
                                Enumeration token: <?php echo htmlspecialchars($user['owner_token'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="feature-links">
                                <a class="feature-link" href="/socialnet/profile.php?owner=<?php echo urlencode($user['username']); ?>">Open by Username</a>
                                <a class="feature-link" href="/socialnet/profile.php?owner=<?php echo urlencode($user['owner_token']); ?>">Open by userX</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="mission-box">
                <h3>Lab note</h3>
                <p>When these direct username and userX enumeration links reveal another member profile to any logged-in user, the application is missing an authorization check on the requested profile owner.</p>
            </div>
        </section>
    </div>
</body>
</html>
