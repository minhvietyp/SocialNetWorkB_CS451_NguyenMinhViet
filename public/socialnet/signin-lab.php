<?php
session_start();
require __DIR__ . '/../../includes/db.php';

$mode = $_GET['mode'] ?? 'vuln';
if ($mode !== 'fixed') {
    $mode = 'vuln';
}
$sessionMode = $_GET['session_mode'] ?? 'vuln';
if ($sessionMode !== 'fixed') {
    $sessionMode = 'vuln';
}

$errors = [];
$username = '';
$password = '';
$executedQuery = '';
$selectedAccount = null;
$verifyResult = null;
$labOutcome = '';
$resultSource = 'No query executed yet.';
$behavior = 'normal';
$demoTargetUsername = 'user5';
$demoHash = '';
$preLoginSessionId = session_id();
$postLoginSessionId = '';
$sessionTransition = 'Submit the form to compare the session ID before and after authentication.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $behavior = ($_POST['behavior'] ?? 'normal') === 'demo_forged_row' ? 'demo_forged_row' : 'normal';
    $demoTargetUsername = trim($_POST['demo_target_username'] ?? 'user5');
    $demoHash = trim($_POST['demo_hash'] ?? '');

    if ($username === '' || $password === '') {
        $errors[] = 'Username and password are required.';
    } elseif ($behavior === 'demo_forged_row' && ($demoTargetUsername === '' || $demoHash === '')) {
        $errors[] = 'Demo forged-row mode requires a target username and a generated hash.';
    } else {
        try {
            if ($behavior === 'demo_forged_row') {
                $executedQuery = "SELECT id, username, fullname, password FROM account WHERE username = '' AND 1=0 UNION SELECT 9999, '" . $demoTargetUsername . "', 'Forged Session Row', '" . $demoHash . "' LIMIT 1";
                $selectedAccount = [
                    'id' => 9999,
                    'username' => $demoTargetUsername,
                    'fullname' => 'Forged Session Row',
                    'password' => $demoHash,
                ];
                $resultSource = 'Controlled demo: simulated forged row representing an unsafe UNION-style authentication result.';
            } else {
                if ($mode === 'vuln') {
                    $executedQuery = "SELECT id, username, fullname, password FROM account WHERE username = '" . $username . "' LIMIT 1";
                    $query = $pdo->query($executedQuery);
                    $selectedAccount = $query->fetch();
                    $resultSource = 'Database row selected through vulnerable merged username lookup.';
                } else {
                    $executedQuery = 'SELECT id, username, fullname, password FROM account WHERE username = :username LIMIT 1';
                    $stmt = $pdo->prepare($executedQuery);
                    $stmt->execute(['username' => $username]);
                    $selectedAccount = $stmt->fetch();
                    $resultSource = 'Database row selected through fixed parameterized username lookup.';
                }
            }

            if ($selectedAccount) {
                $verifyResult = password_verify($password, $selectedAccount['password']);

                if ($verifyResult) {
                    if ($sessionMode === 'fixed') {
                        session_regenerate_id(true);
                    }
                    $_SESSION['account_id'] = $selectedAccount['id'];
                    $_SESSION['username'] = $selectedAccount['username'];
                    $_SESSION['fullname'] = $selectedAccount['fullname'];
                    $postLoginSessionId = session_id();
                    $sessionTransition = $sessionMode === 'fixed'
                        ? 'Fixed flow: the authenticated session uses a regenerated session ID.'
                        : 'Vulnerable flow: the authenticated session kept the same pre-login session ID.';
                    $labOutcome = 'Login succeeded. Session user set to @' . $selectedAccount['username'] . '.';
                } else {
                    $labOutcome = 'A database row was selected, but password_verify() returned FALSE.';
                    $postLoginSessionId = session_id();
                }
            } else {
                $resultSource = 'No account row was returned from the username lookup stage.';
                $labOutcome = 'No matching account row was returned by the query.';
                $postLoginSessionId = session_id();
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SQLi Lab - ATT-5 - SocialNet</title>
    <link rel="stylesheet" href="/css/signin.css">
</head>
<body>
    <div class="signin-container" style="max-width:900px;">
        <div class="signin-card">
            <div class="header">
                <div class="logo">🧪 SQLI ATT-5</div>
                <p class="subtitle">Inspect how unsafe username lookup affects authentication flow.</p>
            </div>

            <div class="form-container">
                <h1 class="signin-title">Login to Any User Lab</h1>

                <div class="hint" style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                    <a href="/socialnet/signin-lab.php?mode=vuln&session_mode=<?php echo urlencode($sessionMode); ?>" class="admin-link"<?php echo $mode === 'vuln' ? ' style="background:#dbeafe;border-color:#60a5fa;"' : ''; ?>>ATT-5 Vulnerable</a>
                    <a href="/socialnet/signin-lab.php?mode=fixed&session_mode=<?php echo urlencode($sessionMode); ?>" class="admin-link"<?php echo $mode === 'fixed' ? ' style="background:#dbeafe;border-color:#60a5fa;"' : ''; ?>>ATT-5 Fixed</a>
                    <a href="/socialnet/signin-lab.php?mode=<?php echo urlencode($mode); ?>&session_mode=vuln" class="admin-link"<?php echo $sessionMode === 'vuln' ? ' style="background:#dcfce7;border-color:#4ade80;"' : ''; ?>>ATT-7 Vulnerable</a>
                    <a href="/socialnet/signin-lab.php?mode=<?php echo urlencode($mode); ?>&session_mode=fixed" class="admin-link"<?php echo $sessionMode === 'fixed' ? ' style="background:#dcfce7;border-color:#4ade80;"' : ''; ?>>ATT-7 Fixed</a>
                    <a href="/socialnet/session-fixation-lab.php" class="admin-link">ATT-7 Walkthrough</a>
                    <a href="/socialnet/hash-lab.php" class="admin-link">Hash Helper</a>
                </div>

                <div class="hint" style="text-align:left;">
                    <p><strong>Authentication Stages</strong></p>
                    <small>Stage 1: select a row by username. Stage 2: validate the typed plaintext password against the selected row's stored hash using <code>password_verify()</code>.</small>
                </div>

                <div class="hint" style="text-align:left;">
                    <p><strong>ATT-7 Session Fixation Comparison</strong></p>
                    <small>Current mode: <strong><?php echo $sessionMode === 'fixed' ? 'Fixed session lifecycle' : 'Vulnerable session lifecycle'; ?></strong>. Vulnerable mode preserves the same guest session ID after login. Fixed mode regenerates a new session ID after authentication.</small>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="error-message">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="/socialnet/signin-lab.php?mode=<?php echo urlencode($mode); ?>&session_mode=<?php echo urlencode($sessionMode); ?>">
                    <div class="form-group">
                        <label for="behavior">Lab Behavior</label>
                        <div class="input-wrapper">
                            <select id="behavior" name="behavior">
                                <option value="normal"<?php echo $behavior === 'normal' ? ' selected' : ''; ?>>Normal database lookup</option>
                                <option value="demo_forged_row"<?php echo $behavior === 'demo_forged_row' ? ' selected' : ''; ?>>Demo: forged row for target user</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="username">Username Input</label>
                        <div class="input-wrapper">
                            <span class="input-icon">👤</span>
                            <input id="username" name="username" type="text"
                                   value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Enter a lab username"
                                   autocomplete="off" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password Input</label>
                        <div class="input-wrapper">
                            <span class="input-icon">🔒</span>
                            <input id="password" name="password" type="password"
                                   value="<?php echo htmlspecialchars($password, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Enter the password to verify"
                                   autocomplete="off" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="demo_target_username">Demo Target Account</label>
                        <div class="input-wrapper">
                            <span class="input-icon">🎯</span>
                            <input id="demo_target_username" name="demo_target_username" type="text"
                                   value="<?php echo htmlspecialchars($demoTargetUsername, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="user5"
                                   autocomplete="off">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="demo_hash">Demo Hash</label>
                        <div class="input-wrapper">
                            <span class="input-icon">🔐</span>
                            <input id="demo_hash" name="demo_hash" type="text"
                                   value="<?php echo htmlspecialchars($demoHash, ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Paste a hash generated from Hash Helper"
                                   autocomplete="off">
                        </div>
                    </div>

                    <button type="submit" class="signin-btn">Run ATT-5 Query</button>
                </form>

                <?php if ($executedQuery !== ''): ?>
                    <div class="hint" style="text-align:left;">
                        <p><strong>Executed SQL</strong></p>
                        <code style="display:block;word-break:break-word;"><?php echo htmlspecialchars($executedQuery, ENT_QUOTES, 'UTF-8'); ?></code>
                    </div>
                <?php endif; ?>

                <div class="hint" style="text-align:left;">
                    <p><strong>Reference Queries</strong></p>
                    <code style="display:block;white-space:pre-wrap;">Vulnerable:
SELECT id, username, fullname, password FROM account WHERE username = '&lt;username_input&gt;' LIMIT 1

Controlled forged-row demo:
SELECT id, username, fullname, password FROM account WHERE username = '' AND 1=0 UNION SELECT 9999, '&lt;target_username&gt;', 'Forged Session Row', '&lt;generated_hash&gt;' LIMIT 1

Fixed:
SELECT id, username, fullname, password FROM account WHERE username = :username LIMIT 1</code>
                </div>

                <div class="hint" style="text-align:left;">
                    <p><strong>Selected Row</strong></p>
                    <?php if ($selectedAccount): ?>
                        <p>ID: <?php echo htmlspecialchars((string) $selectedAccount['id'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p>Username: @<?php echo htmlspecialchars($selectedAccount['username'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p>Full Name: <?php echo htmlspecialchars($selectedAccount['fullname'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p>Stored Hash:</p>
                        <code style="display:block;word-break:break-all;"><?php echo htmlspecialchars($selectedAccount['password'], ENT_QUOTES, 'UTF-8'); ?></code>
                    <?php else: ?>
                        <small>No account selected yet.</small>
                    <?php endif; ?>
                </div>

                <div class="hint" style="text-align:left;">
                    <p><strong>Result Source</strong></p>
                    <p><?php echo htmlspecialchars($resultSource, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="hint" style="text-align:left;">
                    <p><strong>Verification Result</strong></p>
                    <p><?php echo $verifyResult === null ? 'password_verify() has not run yet.' : ($verifyResult ? 'password_verify(): TRUE' : 'password_verify(): FALSE'); ?></p>
                    <p><strong>Authentication Outcome</strong></p>
                    <p><?php echo htmlspecialchars($labOutcome !== '' ? $labOutcome : 'Submit the form to inspect the authentication flow.', ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="hint" style="text-align:left;">
                    <p><strong>Session ID Transition</strong></p>
                    <p>Before login:</p>
                    <code style="display:block;word-break:break-all;"><?php echo htmlspecialchars($preLoginSessionId, ENT_QUOTES, 'UTF-8'); ?></code>
                    <p style="margin-top:12px;">After login:</p>
                    <code style="display:block;word-break:break-all;"><?php echo htmlspecialchars($postLoginSessionId !== '' ? $postLoginSessionId : session_id(), ENT_QUOTES, 'UTF-8'); ?></code>
                    <p style="margin-top:12px;"><?php echo htmlspecialchars($sessionTransition, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
