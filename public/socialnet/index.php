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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.15);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .welcome-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            color: white;
            box-shadow: 0 4px 15px rgba(245, 87, 108, 0.3);
        }

        .welcome-text h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .welcome-text p {
            margin: 5px 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .stats {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .stat-item {
            text-align: center;
            background: rgba(255, 255, 255, 0.1);
            padding: 15px 20px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
            margin-top: 2px;
        }

        .main-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .content-section {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .section-icon {
            font-size: 1.5rem;
        }

        .section-title {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            color: #1e293b;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 25px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .profile-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
        }

        .profile-info h3 {
            margin: 0 0 5px 0;
            font-size: 1.3rem;
            color: #1e293b;
        }

        .profile-info p {
            margin: 0;
            color: #64748b;
            font-size: 1rem;
        }

        .users-grid {
            display: grid;
            gap: 15px;
        }

        .user-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }

        .user-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: #667eea;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #a855f7 0%, #ec4899 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            font-weight: bold;
            color: white;
            flex-shrink: 0;
        }

        .user-info h4 {
            margin: 0 0 4px 0;
            font-size: 1.1rem;
            color: #1e293b;
            font-weight: 600;
        }

        .user-info p {
            margin: 0;
            color: #64748b;
            font-size: 0.9rem;
        }

        .search-form {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .search-input {
            flex: 1;
            min-width: 0;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: #334155;
            font-size: 1rem;
        }

        .search-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.12);
        }

        .search-btn {
            padding: 12px 18px;
            border: 0;
            border-radius: 8px;
            background: #667eea;
            color: white;
            cursor: pointer;
            font-weight: 600;
        }

        .search-btn:hover {
            background: #5a67d8;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #64748b;
        }

        .empty-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .sidebar-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .sidebar-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #1e293b;
        }

        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
            color: #475569;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .recent-activity {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #667eea;
            flex-shrink: 0;
        }

        .activity-text {
            font-size: 0.9rem;
            color: #64748b;
        }

        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
            }

            .header-content {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }

            .stats {
                justify-content: center;
            }

            .welcome-section {
                flex-direction: column;
                gap: 15px;
            }

            .welcome-text h1 {
                font-size: 2rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 15px;
            }

            .header {
                padding: 30px 0;
            }

            .content-section {
                padding: 20px;
            }

            .stats {
                flex-wrap: wrap;
                gap: 15px;
            }

            .search-form {
                flex-direction: column;
            }
        }

        /* Animation */
        .content-section {
            animation: fadeInUp 0.6s ease-out;
        }

        .sidebar-card {
            animation: fadeInUp 0.6s ease-out 0.2s both;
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
                    <a href="/admin/newuser.php" class="action-btn" style="display: inline-flex; margin-top: 15px;">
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
