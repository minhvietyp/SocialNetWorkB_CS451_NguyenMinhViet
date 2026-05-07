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
    </div>
</body>
</html>

