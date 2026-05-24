<?php
session_start();

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>About - SocialNet</title>
    <link rel="stylesheet" href="/css/about.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <section class="about-header">
            <div class="about-header-content">
                <h1>About</h1>
            </div>
        </section>

        <section class="about-card featured">
            <div class="card-title">
                <span class="card-title-icon">🎓</span>
                <h2>Student Information</h2>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Student Name</span>
                    <span class="info-value">nganh.cc</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Student Number</span>
                    <span class="info-value">Demo-0001</span>
                </div>
            </div>
        </section>

        <section class="about-card featured">
            <div class="card-title">
                <span class="card-title-icon">🎯</span>
                <h2>Community Campaigns</h2>
            </div>

            <div class="features-grid">
                <a class="feature-item" href="/socialnet/discover.php">
                    <div class="feature-icon">👥</div>
                    <div class="feature-name">Discover Members</div>
                    <div class="feature-desc">Open the trending member board.</div>
                </a>
                <a class="feature-item" href="/socialnet/profile-reward.php">
                    <div class="feature-icon">✨</div>
                    <div class="feature-name">Profile Reward</div>
                    <div class="feature-desc">Unlock a profile style campaign.</div>
                </a>
                <a class="feature-item" href="/socialnet/bonus.php">
                    <div class="feature-icon">🚀</div>
                    <div class="feature-name">Growth Bonus</div>
                    <div class="feature-desc">Activate a one-click community booster.</div>
                </a>
            </div>
        </section>
    </div>
</body>
</html>

