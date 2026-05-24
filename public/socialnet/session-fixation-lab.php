<?php
session_start();

$currentSessionId = session_id();
$isAuthenticated = isset($_SESSION['account_id']);
$stateLabel = $isAuthenticated ? 'Authenticated session' : 'Guest session';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ATT-7 Lab - SocialNet</title>
    <link rel="stylesheet" href="/css/setting.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <div class="settings-header">
            <h1>🔐 ATT-7 Session Fixation Walkthrough</h1>
            <p>Compare a login flow that preserves the same guest session identifier with a fixed flow that regenerates the session ID after authentication.</p>
        </div>

        <div class="settings-content">
            <div class="query-panel query-panel-light">
                <div class="query-title">Current Session</div>
                <p class="query-preview query-preview-dark">State: <?php echo htmlspecialchars($stateLabel, ENT_QUOTES, 'UTF-8'); ?></p>
                <pre class="query-preview"><?php echo htmlspecialchars($currentSessionId, ENT_QUOTES, 'UTF-8'); ?></pre>
            </div>

            <div class="info-box">
                <h3>ATT-7 Flow</h3>
                <p>1. A browser starts with a guest session ID. 2. The vulnerable flow logs in without replacing that identifier. 3. The fixed flow calls <code>session_regenerate_id(true)</code> after successful authentication and breaks the fixation chain.</p>
            </div>

            <div class="query-panel query-panel-light">
                <div class="query-title">Lab Comparison</div>
                <pre class="query-preview query-preview-dark">Vulnerable mode:
- Sign in succeeds
- Session ID before login == Session ID after login

Fixed mode:
- Sign in succeeds
- session_regenerate_id(true) issues a new session ID
- The pre-login identifier is no longer trusted for the authenticated state</pre>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/signin-lab.php?mode=fixed&session_mode=vuln'">
                    <span>🧪</span>
                    Open ATT-7 Vulnerable Flow
                </button>
                <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/signin-lab.php?mode=fixed&session_mode=fixed'">
                    <span>🛡️</span>
                    Open ATT-7 Fixed Flow
                </button>
            </div>

            <div class="query-panel query-panel-light">
                <div class="query-title">Mitigation Notes</div>
                <pre class="query-preview query-preview-dark">Primary fix:
session_regenerate_id(true);

Defense-in-depth:
- cookie_httponly = true
- cookie_samesite = 'Lax' or 'Strict'
- never keep the guest session ID as the authenticated session identifier</pre>
            </div>
        </div>
    </div>
</body>
</html>
