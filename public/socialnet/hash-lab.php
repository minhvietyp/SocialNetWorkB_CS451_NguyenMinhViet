<?php
session_start();

$plainPassword = '';
$generatedHash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plainPassword = $_POST['plain_password'] ?? '';
    if ($plainPassword !== '') {
        $generatedHash = password_hash($plainPassword, PASSWORD_DEFAULT);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hash Helper Lab - SocialNet</title>
    <link rel="stylesheet" href="/css/signin.css">
</head>
<body>
    <div class="signin-container" style="max-width:760px;">
        <div class="signin-card">
            <div class="header">
                <div class="logo">🔐 Hash Helper</div>
                <p class="subtitle">Generate password hashes to understand ATT-5 authentication flow.</p>
            </div>

            <div class="form-container">
                <h1 class="signin-title">Password Hash Lab</h1>

                <form method="post" action="/socialnet/hash-lab.php">
                    <div class="form-group">
                        <label for="plain_password">Plaintext Password</label>
                        <div class="input-wrapper">
                            <span class="input-icon">🧪</span>
                            <input id="plain_password" name="plain_password" type="text"
                                   value="<?php echo htmlspecialchars($plainPassword, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Type a lab password"
                                   autocomplete="off">
                        </div>
                    </div>

                    <button type="submit" class="signin-btn">Generate Hash</button>
                </form>

                <?php if ($generatedHash !== ''): ?>
                    <div class="hint" style="text-align:left;">
                        <p><strong>Plaintext</strong></p>
                        <code><?php echo htmlspecialchars($plainPassword, ENT_QUOTES, 'UTF-8'); ?></code>
                        <p style="margin-top:16px;"><strong>Generated Hash</strong></p>
                        <code style="display:block;word-break:break-all;"><?php echo htmlspecialchars($generatedHash, ENT_QUOTES, 'UTF-8'); ?></code>
                        <p style="margin-top:16px;"><strong>Lab note</strong></p>
                        <small>`password_hash()` may produce different hashes for the same plaintext on each run, but `password_verify()` can still validate them correctly.</small>
                    </div>
                <?php endif; ?>

                <div class="hint">
                    <p class="signup-prompt">Use this helper before ATT-5</p>
                    <small>Copy the generated hash into the <strong>Demo Hash</strong> field on the ATT-5 page when using the controlled forged-row demonstration.</small><br>
                    <a href="/socialnet/signin-lab.php?mode=vuln" class="admin-link">Open SQLI ATT-5</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
