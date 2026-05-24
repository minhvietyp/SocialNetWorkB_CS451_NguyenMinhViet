<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$ownerToken = trim($_GET['owner'] ?? '');
$ownerSource = 'session';
$account = null;
$error = '';

if ($ownerToken !== '') {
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

if (!$account) {
    $error = 'Profile owner not found for the ATT-6 walkthrough.';
}

$storedDescription = $account['description'] ?? '';
$safeDescription = htmlspecialchars($storedDescription, ENT_QUOTES, 'UTF-8');
$unsafeSnippet = "<div class=\"description-box\">" . $storedDescription . "</div>";
$safeSnippet = "<div class=\"description-box\">" . $safeDescription . "</div>";
$selectedOwner = $account['username'] ?? ($_SESSION['username'] ?? '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ATT-6 Lab - SocialNet</title>
    <link rel="stylesheet" href="/css/setting.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <div class="settings-header">
            <h1>🛡️ ATT-6 Stored XSS Walkthrough</h1>
            <p>Use the existing bio field as the injection point, then compare vulnerable rendering against the fixed output-encoding path.</p>
        </div>

        <div class="settings-content">
            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-content">
                        <div class="alert-title">ATT-6 unavailable</div>
                        <div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="info-box">
                    <h3>ATT-6 Flow</h3>
                    <p>1. Save profile content in <code>/socialnet/setting.php</code>. 2. View that stored content through <code>/socialnet/profile.php?owner=...</code>. 3. Compare the unsafe render path against the encoded fixed path below.</p>
                </div>

                <div class="query-panel query-panel-light">
                    <div class="query-title">Selected Profile</div>
                    <p class="query-preview query-preview-dark">Owner: @<?php echo htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8'); ?> | Loaded via: <?php echo htmlspecialchars($ownerSource, ENT_QUOTES, 'UTF-8'); ?></p>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/setting.php'">
                            <span>✏️</span>
                            Edit Bio in Settings
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/profile.php?owner=<?php echo urlencode($selectedOwner); ?>'">
                            <span>👁️</span>
                            Open Profile Page
                        </button>
                    </div>
                </div>

                <div class="query-panel">
                    <div class="query-title">Stored Database Value</div>
                    <pre class="query-preview"><?php echo $safeDescription !== '' ? $safeDescription : 'No bio stored yet.'; ?></pre>
                </div>

                <div class="query-panel query-panel-light">
                    <div class="query-title">Vulnerable Render Path</div>
                    <p class="query-preview query-preview-dark">This is the server-side HTML source that a vulnerable page would send to the browser if it printed the bio directly. It is shown as text here only, so nothing executes in this lab.</p>
                    <pre class="query-preview"><?php echo htmlspecialchars($unsafeSnippet, ENT_QUOTES, 'UTF-8'); ?></pre>
                </div>

                <div class="query-panel query-panel-light">
                    <div class="query-title">Fixed Render Path</div>
                    <p class="query-preview query-preview-dark">This is the safe server-side HTML source after applying <code>htmlspecialchars(..., ENT_QUOTES, 'UTF-8')</code> to the stored bio.</p>
                    <pre class="query-preview"><?php echo htmlspecialchars($safeSnippet, ENT_QUOTES, 'UTF-8'); ?></pre>
                </div>

                <div class="query-panel query-panel-light">
                    <div class="query-title">Session Hijacking Discussion</div>
                    <pre class="query-preview query-preview-dark">If a page renders user-controlled script content directly, that script runs in the victim's browser context.

Without HttpOnly:
- JavaScript can attempt to read document.cookie
- A session identifier may be exposed if the cookie is script-readable

With HttpOnly enabled:
- JavaScript cannot read the session cookie
- The stored XSS bug is still serious, but direct session theft becomes harder</pre>
                </div>

                <div class="query-panel query-panel-light">
                    <div class="query-title">Mitigation Checklist</div>
                    <pre class="query-preview query-preview-dark">1. Encode user-controlled output before inserting it into HTML:
   htmlspecialchars($description, ENT_QUOTES, 'UTF-8')

2. Harden the session cookie configuration:
   cookie_httponly = true
   cookie_samesite = 'Lax' or 'Strict'

3. Keep profile updates scoped to data only:
   treat the bio as plain text, not HTML or script content</pre>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
