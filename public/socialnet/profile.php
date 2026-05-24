<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$ownerToken = trim($_GET['owner'] ?? '');
$account = null;
$error = '';
$ownerSource = 'session';

if ($ownerToken !== '') {
    // INTENTIONALLY VULNERABLE (for security lab):
    // Any logged-in user can access profiles either by guessed sequential token
    // (user1, user2, user3...) or by direct username without an authorization check.
    $ownerIndex = null;

    if (preg_match('/^user(\d+)$/i', $ownerToken, $matches)) {
        $ownerIndex = (int) $matches[1];
    } elseif (ctype_digit($ownerToken)) {
        $ownerIndex = (int) $ownerToken;
    }

    if ($ownerIndex !== null && $ownerIndex > 0) {
        $offset = $ownerIndex - 1;
        $stmt = $pdo->prepare('SELECT username, fullname, description FROM account ORDER BY id ASC LIMIT 1 OFFSET :offset');
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $account = $stmt->fetch();
        $ownerSource = 'enumerated token';
    } else {
        $stmt = $pdo->prepare('SELECT username, fullname, description FROM account WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $ownerToken]);
        $account = $stmt->fetch();
        $ownerSource = 'direct username';
    }
} else {
    $stmt = $pdo->prepare('SELECT username, fullname, description FROM account WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int) $_SESSION['account_id']]);
    $account = $stmt->fetch();
}

if (!$account && $error === '') {
    $error = 'Profile owner not found.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profile - SocialNet</title>
    <link rel="stylesheet" href="/css/profile.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <?php if ($error !== ''): ?>
            <div class="error-message">
                <span>⚠️</span> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php else: ?>
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-header-content">
                    <div class="profile-avatar-large">
                        <?php echo htmlspecialchars(substr($account['fullname'], 0, 1), ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <h1><?php echo htmlspecialchars($account['fullname'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <div class="profile-username">@<?php echo htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <span class="status-badge">✓ Active Member</span>
                    
                    <div class="profile-stats">
                        <div class="stat-box">
                            <span class="stat-number">5</span>
                            <span class="stat-label">Posts</span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-number">12</span>
                            <span class="stat-label">Followers</span>
                        </div>
                        <div class="stat-box">
                            <span class="stat-number">8</span>
                            <span class="stat-label">Following</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Content -->
            <div class="profile-content">
                <div class="about-section">
                    <div class="about-title">
                        <span class="about-icon">📝</span>
                        <h2>About</h2>
                    </div>

                    <div class="profile-info-grid">
                        <div class="info-item">
                            <span class="info-label">Username</span>
                            <span class="info-value">@<?php echo htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Full Name</span>
                            <span class="info-value"><?php echo htmlspecialchars($account['fullname'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Member Since</span>
                            <span class="info-value">May 2026</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Loaded Via</span>
                            <span class="info-value"><?php echo htmlspecialchars($ownerSource, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>

                    <div class="info-label bio-label">Bio</div>
                    <div class="description-box">
                        <?php if (!empty($account['description'])): ?>
                            <?php echo htmlspecialchars($account['description'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            <span class="description-empty">No bio added yet</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="sidebar">
                    <div class="sidebar-card">
                        <div class="sidebar-title">
                            <span>🔗</span>
                            Quick Actions
                        </div>
                        <button class="action-btn" onclick="window.location.href='/socialnet/setting.php'">
                            <span>✏️</span>
                            Edit Profile
                        </button>
                        <button class="action-btn action-btn-discover" onclick="window.location.href='/socialnet/discover.php'">
                            <span>🌐</span>
                            Discover Members
                        </button>
                        <button class="action-btn action-btn-home" onclick="window.location.href='/socialnet/index.php'">
                            <span>🏠</span>
                            Back to Home
                        </button>
                    </div>

                    <div class="sidebar-card">
                        <div class="sidebar-title">
                            <span>ℹ️</span>
                            Profile Stats
                        </div>
                        <div class="profile-stats-grid">
                            <div>
                                <div class="profile-stat-value">24</div>
                                <div class="profile-stat-label">Views</div>
                            </div>
                            <div>
                                <div class="profile-stat-value">100%</div>
                                <div class="profile-stat-label">Complete</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
