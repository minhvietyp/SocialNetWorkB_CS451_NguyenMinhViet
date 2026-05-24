<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$labErrors = [];
$labSuccess = false;
$labDescription = '';
$labTargetUsername = '';
$labMode = $_GET['mode'] ?? 'vuln';
$labMode = $labMode === 'fixed' ? 'fixed' : 'vuln';
$labBehavior = 'single';
$labExecutedQuery = '';
$labRowsAffected = null;
$labAffectedAccounts = [];

$currentStmt = $pdo->prepare('SELECT username, fullname FROM account WHERE id = :id LIMIT 1');
$currentStmt->execute(['id' => (int) $_SESSION['account_id']]);
$currentAccount = $currentStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $labDescription = trim($_POST['lab_description'] ?? '');
    $labTargetUsername = trim($_POST['target_username'] ?? '');
    $labBehavior = ($_POST['lab_behavior'] ?? 'single') === 'demo_all' ? 'demo_all' : 'single';

    if ($labBehavior === 'single' && $labTargetUsername === '') {
        $labErrors[] = 'Target username is required for single-user mode.';
    }

    if (mb_strlen($labDescription) > 1000) {
        $labErrors[] = 'Lab description must be 1000 characters or fewer.';
    }

    if (empty($labErrors)) {
        try {
            if ($labMode === 'vuln') {
                if ($labBehavior === 'demo_all') {
                    $labExecutedQuery = "UPDATE account SET description = '" . $labDescription . "' ORDER BY username ASC";
                    $labRowsAffected = $pdo->exec($labExecutedQuery);
                } else {
                    $labExecutedQuery = "UPDATE account SET description = '" . $labDescription . "' WHERE username = '" . $labTargetUsername . "'";
                    $labRowsAffected = $pdo->exec($labExecutedQuery);
                }
            } else {
                $labExecutedQuery = 'UPDATE account SET description = :description WHERE username = :target_username';
                $update = $pdo->prepare($labExecutedQuery);
                $update->execute([
                    'description' => $labDescription,
                    'target_username' => $labTargetUsername,
                ]);
                $labRowsAffected = $update->rowCount();
            }

            $labSuccess = true;
        } catch (PDOException $e) {
            $labErrors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$accountsStmt = $pdo->query('SELECT username, fullname, description FROM account ORDER BY username ASC');
$allAccounts = $accountsStmt->fetchAll();

if ($labSuccess || !empty($labErrors)) {
    if ($labBehavior === 'demo_all' || ($labMode === 'vuln' && $labTargetUsername === '')) {
        $labAffectedAccounts = $allAccounts;
    } elseif ($labTargetUsername !== '') {
        foreach ($allAccounts as $row) {
            if ($row['username'] === $labTargetUsername) {
                $labAffectedAccounts[] = $row;
                break;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SQLi Lab - ATT-3 - SocialNet</title>
    <link rel="stylesheet" href="/css/setting.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <div class="settings-header">
            <h1>🧪 ATT-3 SQL Injection Lab</h1>
            <p>Compare a merged <code>UPDATE</code> query against a parameterized one on a dedicated lab page.</p>
        </div>

        <div class="settings-content">
            <div class="mode-switch">
                <a href="/socialnet/setting-lab.php?mode=vuln" class="mode-link<?php echo $labMode === 'vuln' ? ' mode-link-active' : ''; ?>">Vulnerable Mode</a>
                <a href="/socialnet/setting-lab.php?mode=fixed" class="mode-link<?php echo $labMode === 'fixed' ? ' mode-link-active' : ''; ?>">Fixed Mode</a>
            </div>

            <div class="info-box">
                <h3>Lab setup</h3>
                <p>Current session user: <strong><?php echo htmlspecialchars($currentAccount['username'] ?? 'unknown', ENT_QUOTES, 'UTF-8'); ?></strong>. This page is separated from the normal settings page so ATT-3 can be tested without cluttering profile editing.</p>
            </div>

            <div class="info-box">
                <h3>Quick Test Presets</h3>
                <p>Use these helpers to fill the lab form with safe sample values. They trigger only the built-in demo paths already implemented on this page.</p>
                <div class="preset-actions">
                    <button type="button" class="preset-btn" onclick="applyAtt3Preset('single')">Preset: Target One User</button>
                    <button type="button" class="preset-btn" onclick="applyAtt3Preset('all')">Preset: Demo All Users</button>
                    <button type="button" class="preset-btn" onclick="clearAtt3Preset()">Clear Lab Inputs</button>
                </div>
            </div>

            <?php if ($labSuccess): ?>
                <div class="alert alert-success">
                    <div class="alert-icon">✓</div>
                    <div class="alert-content">
                        <div class="alert-title">ATT-3 query executed</div>
                        <div>Review the executed SQL and affected accounts below.</div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($labErrors)): ?>
                <div class="alert alert-error">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-content">
                        <div class="alert-title">ATT-3 lab error</div>
                        <ul>
                            <?php foreach ($labErrors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="/socialnet/setting-lab.php?mode=<?php echo urlencode($labMode); ?>">
                <div class="form-section">
                    <div class="form-group">
                        <label for="lab_behavior" class="form-label">
                            <span class="form-label-icon">🧭</span>
                            ATT-3 Behavior
                        </label>
                        <div class="form-description">
                            Use <strong>Target one user</strong> to simulate a restricted update. Use <strong>Demo: all users</strong> to demonstrate the broader impact section safely.
                        </div>
                        <select id="lab_behavior" name="lab_behavior" class="lab-input">
                            <option value="single"<?php echo $labBehavior === 'single' ? ' selected' : ''; ?>>Target one user</option>
                            <option value="demo_all"<?php echo $labBehavior === 'demo_all' ? ' selected' : ''; ?>>Demo: all users</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="target_username" class="form-label">
                            <span class="form-label-icon">🎯</span>
                            Target Username
                        </label>
                        <div class="form-description">
                            This field represents the account that should be updated in single-user mode.
                        </div>
                        <input id="target_username" name="target_username" type="text" class="lab-input" value="<?php echo htmlspecialchars($labTargetUsername, ENT_QUOTES, 'UTF-8'); ?>" placeholder="alice, bob, demo12345">
                    </div>

                    <div class="form-group">
                        <label for="lab_description" class="form-label">
                            <span class="form-label-icon">📝</span>
                            Lab Bio Input
                        </label>
                        <div class="form-description">
                            This value is merged directly into the SQL string in vulnerable mode, or bound safely as data in fixed mode.
                        </div>
                        <textarea id="lab_description" name="lab_description" placeholder="Type the lab bio message here..."><?php echo htmlspecialchars($labDescription, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span>🧪</span>
                            Run ATT-3 Query
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/setting.php'">
                            <span>⚙️</span>
                            Back to Settings
                        </button>
                    </div>
                </div>
            </form>

            <?php if ($labExecutedQuery !== ''): ?>
                <div class="query-panel">
                    <div class="query-title">Executed SQL</div>
                    <pre class="query-preview"><?php echo htmlspecialchars($labExecutedQuery, ENT_QUOTES, 'UTF-8'); ?></pre>
                </div>
            <?php endif; ?>

            <div class="query-panel">
                <div class="query-title">Reference Queries</div>
                <pre class="query-preview">Vulnerable:
UPDATE account SET description = '&lt;description_input&gt;' WHERE username = '&lt;target_input&gt;'

Vulnerable demo-all outcome:
UPDATE account SET description = '&lt;description_input&gt;' ORDER BY username ASC

Fixed:
UPDATE account SET description = :description WHERE username = :target_username</pre>
            </div>

            <div class="query-panel">
                <div class="query-title">Affected Accounts</div>
                <p class="query-preview"><?php echo $labRowsAffected === null ? '0' : (int) $labRowsAffected; ?> row(s) affected.</p>
                <?php if (empty($labAffectedAccounts)): ?>
                    <p class="query-preview">Run the ATT-3 lab form above to inspect updated accounts.</p>
                <?php else: ?>
                    <div class="account-grid">
                        <?php foreach ($labAffectedAccounts as $row): ?>
                            <div class="account-card">
                                <div class="account-name"><?php echo htmlspecialchars($row['fullname'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="account-username">@<?php echo htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="account-description"><?php echo htmlspecialchars($row['description'] ?? 'No bio set', ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function applyAtt3Preset(kind) {
            const behavior = document.getElementById('lab_behavior');
            const target = document.getElementById('target_username');
            const description = document.getElementById('lab_description');

            if (!behavior || !target || !description) {
                return;
            }

            if (kind === 'single') {
                behavior.value = 'single';
                target.value = 'demo12345';
                description.value = 'Lab status update for the selected profile.';
            } else {
                behavior.value = 'demo_all';
                target.value = '';
                description.value = 'Lab status update applied to the demo-all path.';
            }
        }

        function clearAtt3Preset() {
            const behavior = document.getElementById('lab_behavior');
            const target = document.getElementById('target_username');
            const description = document.getElementById('lab_description');

            if (!behavior || !target || !description) {
                return;
            }

            behavior.value = 'single';
            target.value = '';
            description.value = '';
        }
    </script>
</body>
</html>
