<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$ownerName = trim($_GET['owner'] ?? '');
$account = null;
$error = '';

if ($ownerName !== '') {
    $stmt = $pdo->prepare('SELECT username, fullname, description FROM account WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $ownerName]);
    $account = $stmt->fetch();
} else {
    $stmt = $pdo->prepare('SELECT username, fullname, description FROM account WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int) $_SESSION['account_id']]);
    $account = $stmt->fetch();
}

if (!$account) {
    $error = 'Profile owner not found.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profile - SocialNet</title>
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .profile-header::after {
            content: '';
            position: absolute;
            bottom: -20%;
            left: -5%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .profile-header-content {
            position: relative;
            z-index: 1;
        }

        .profile-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            font-weight: bold;
            color: white;
            margin: 0 auto 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            border: 4px solid rgba(255, 255, 255, 0.3);
        }

        .profile-header h1 {
            margin: 0 0 5px 0;
            font-size: 2.5rem;
            font-weight: 700;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .profile-username {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 20px;
            color: #e0e7ff;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
            gap: 15px;
            margin-top: 25px;
        }

        .stat-box {
            background: rgba(255, 255, 255, 0.1);
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            backdrop-filter: blur(10px);
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            display: block;
        }

        .stat-label {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-top: 5px;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .about-section {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .about-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .about-title h2 {
            margin: 0;
            font-size: 1.4rem;
            color: #1e293b;
        }

        .about-icon {
            font-size: 1.5rem;
        }

        .profile-info-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 500;
            color: #1e293b;
            word-break: break-word;
        }

        .description-box {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
            margin-top: 20px;
            line-height: 1.8;
            color: #475569;
            white-space: pre-wrap;
            word-wrap: break-word;
            min-height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .description-empty {
            color: #94a3b8;
            font-style: italic;
            text-align: center;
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
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            width: 100%;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .action-btn:active {
            transform: translateY(0);
        }

        .status-badge {
            display: inline-block;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 10px;
        }

        .error-message {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 1px solid #fca5a5;
            color: #dc2626;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.1);
        }

        @media (max-width: 768px) {
            .profile-header {
                padding: 40px 30px;
            }

            .profile-header h1 {
                font-size: 2rem;
            }

            .profile-content {
                grid-template-columns: 1fr;
            }

            .profile-avatar-large {
                width: 100px;
                height: 100px;
                font-size: 3rem;
            }

            .profile-stats {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 15px;
            }

            .profile-header {
                padding: 30px 20px;
            }

            .profile-header h1 {
                font-size: 1.6rem;
            }

            .about-section,
            .sidebar-card {
                padding: 20px;
            }

            .profile-stats {
                grid-template-columns: 1fr;
            }
        }

        /* Animation */
        .about-section,
        .sidebar-card {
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
                    </div>

                    <div class="info-label" style="margin-top: 25px; margin-bottom: 10px;">Bio</div>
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
                        <button class="action-btn" style="background: linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%); margin-top: 10px;" onclick="window.location.href='/socialnet/index.php'">
                            <span>🏠</span>
                            Back to Home
                        </button>
                    </div>

                    <div class="sidebar-card">
                        <div class="sidebar-title">
                            <span>ℹ️</span>
                            Profile Stats
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; text-align: center;">
                            <div>
                                <div style="font-size: 1.5rem; font-weight: bold; color: #667eea;">24</div>
                                <div style="font-size: 0.85rem; color: #64748b;">Views</div>
                            </div>
                            <div>
                                <div style="font-size: 1.5rem; font-weight: bold; color: #667eea;">100%</div>
                                <div style="font-size: 0.85rem; color: #64748b;">Complete</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
