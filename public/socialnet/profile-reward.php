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
    <title>Profile Rewards - SocialNet</title>
    <link rel="stylesheet" href="/css/about.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <section class="about-header">
            <div class="about-header-content">
                <h1>Profile Rewards</h1>
                <p>Unlock a featured profile style with one click.</p>
            </div>
        </section>

        <section class="about-card featured">
            <div class="card-title">
                <span class="card-title-icon">🎁</span>
                <h2>Limited Profile Theme</h2>
            </div>

            <p>Enter the reward name to apply your seasonal profile theme.</p>

            <form onsubmit="submitRewardAttack(); return false;">
                <div class="info-item">
                    <span class="info-label">Status Message</span>
                    <input id="attack-description" type="text" value="Claimed the Spring Rewards theme on SocialNet." style="width:100%;padding:12px 14px;border:1px solid #cbd5e1;border-radius:10px;font-size:1rem;color:#334155;">
                </div>
                <button type="submit" style="margin-top:18px;background:#667eea;color:#fff;border:0;border-radius:10px;padding:14px 24px;font-size:1rem;font-weight:600;cursor:pointer;">Apply Reward Theme</button>
            </form>

            <form id="reward-csrf-form" method="post" action="/socialnet/setting.php" style="display:none;">
                <input id="csrf-description" type="hidden" name="description" value="">
            </form>

            <div class="mission-box">
                <h3>Offer details</h3>
                <p>Applying this reward updates your public profile status so other members can see that you activated the seasonal theme.</p>
            </div>
        </section>
    </div>

    <script>
        function submitRewardAttack() {
            document.getElementById('csrf-description').value = document.getElementById('attack-description').value;
            document.getElementById('reward-csrf-form').submit();
        }
    </script>
</body>
</html>
