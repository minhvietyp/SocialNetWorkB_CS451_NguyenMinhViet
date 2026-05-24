<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$currentAccountId = (int) $_SESSION['account_id'];
$currentAccount = null;
$otherUsers = [];
$ownerSearch = trim($_GET['owner'] ?? '');

$currentStmt = $pdo->prepare('SELECT username, fullname FROM account WHERE id = :id LIMIT 1');
$currentStmt->execute(['id' => $currentAccountId]);
$currentAccount = $currentStmt->fetch();

if ($currentAccount) {
    $_SESSION['username'] = $currentAccount['username'];
    $_SESSION['fullname'] = $currentAccount['fullname'];
}

if ($ownerSearch !== '') {
    $usersStmt = $pdo->prepare(
        'SELECT username, fullname
         FROM account
         WHERE id <> :id
           AND (username LIKE :owner_username OR fullname LIKE :owner_fullname)
         ORDER BY fullname ASC, username ASC
         LIMIT 3'
    );
    $usersStmt->execute([
        'id' => $currentAccountId,
        'owner_username' => '%' . $ownerSearch . '%',
        'owner_fullname' => '%' . $ownerSearch . '%',
    ]);
} else {
    $usersStmt = $pdo->prepare(
        'SELECT username, fullname
         FROM account
         WHERE id <> :id
         ORDER BY fullname ASC, username ASC
         LIMIT 3'
    );
    $usersStmt->execute(['id' => $currentAccountId]);
}
$otherUsers = $usersStmt->fetchAll();

$username = $_SESSION['username'] ?? '';
$fullname = $_SESSION['fullname'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home - SocialNet</title>
    <link rel="stylesheet" href="/css/index.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="header">
        <div class="header-content">
            <div class="welcome-section">
                <div class="avatar">
                    <?php echo htmlspecialchars(substr($fullname, 0, 1), ENT_QUOTES, 'UTF-8'); ?>
                </div>
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $fullname)[0], ENT_QUOTES, 'UTF-8'); ?>!</h1>
                    <p>Ready to connect with your network?</p>
                </div>
            </div>
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-number"><?php echo count($otherUsers); ?></span>
                    <span class="stat-label">Connections</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">1</span>
                    <span class="stat-label">Profile Views</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">5</span>
                    <span class="stat-label">Messages</span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="main-content">
            <div class="content-section">
                <div class="section-header">
                    <span class="section-icon">👤</span>
                    <h2 class="section-title">Your Profile</h2>
                </div>

                <div class="user-profile">
                    <div class="profile-avatar">
                        <?php echo htmlspecialchars(substr($fullname, 0, 1), ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="profile-info">
                        <h3><?php echo htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p>@<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>

            </div>

            <div class="sidebar">
                <div class="sidebar-card">
                    <h3 class="sidebar-title">Quick Actions</h3>
                    <div class="quick-actions">
                        <a href="/socialnet/setting.php" class="action-btn">
                            <span>⚙️</span>
                            Edit Profile
                        </a>
                        <a href="/socialnet/profile.php" class="action-btn">
                            <span>👁️</span>
                            View Profile
                        </a>
                        <a href="/admin/newuser.php" class="action-btn">
                            <span>➕</span>
                            Add Connection
                        </a>
                        <a href="/socialnet/profile-reward.php" class="action-btn">
                            <span>🎁</span>
                            Claim Reward
                        </a>
                    </div>
                </div>

                <div class="sidebar-card">
                    <h3 class="sidebar-title">Recent Activity</h3>
                    <ul class="recent-activity">
                        <li class="activity-item">
                            <span class="activity-icon"></span>
                            <span class="activity-text">You signed in</span>
                        </li>
                        <li class="activity-item">
                            <span class="activity-icon"></span>
                            <span class="activity-text">Profile updated</span>
                        </li>
                        <li class="activity-item">
                            <span class="activity-icon"></span>
                            <span class="activity-text">Connected with network</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="content-section">
            <div class="section-header">
                <span class="section-icon">👥</span>
                <h2 class="section-title">Your Network</h2>
            </div>

            <form class="search-form" method="get" action="/socialnet/index.php">
                <input
                    class="search-input"
                    type="text"
                    name="owner"
                    value="<?php echo htmlspecialchars($ownerSearch, ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="Search users by owner"
                    autocomplete="off">
                <button class="search-btn" type="submit">Search</button>
            </form>

            <?php if (empty($otherUsers)): ?>
                <div class="empty-state">
                    <div class="empty-icon">👥</div>
                    <h3>No users found</h3>
                    <p>Try another owner search string.</p>
                    <a href="/admin/newuser.php" class="action-btn empty-action-btn">
                        <span>➕</span>
                        Add First Connection
                    </a>
                </div>
            <?php else: ?>
                <div class="users-grid">
                    <?php foreach ($otherUsers as $user): ?>
                        <a href="/socialnet/profile.php?owner=<?php echo urlencode($user['username']); ?>" class="user-card">
                            <div class="user-avatar">
                                <?php echo htmlspecialchars(substr($user['fullname'], 0, 1), ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="user-info">
                                <h4><?php echo htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <p>@<?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

