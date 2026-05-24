<?php
session_start();
require __DIR__ . '/../../includes/db.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: /socialnet/signin.php');
    exit;
}

$mode = $_GET['mode'] ?? 'vuln';
if ($mode !== 'fixed') {
    $mode = 'vuln';
}

$accountId = (int) $_SESSION['account_id'];
$errors = [];
$success = false;
$ownerInput = '';
$executedQuery = '';
$results = [];
$queryBehavior = 'single';
$currentAccount = null;

$currentStmt = $pdo->prepare('SELECT username, fullname FROM account WHERE id = :id LIMIT 1');
$currentStmt->execute(['id' => $accountId]);
$currentAccount = $currentStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ownerInput = trim($_POST['owner'] ?? '');
    $queryBehavior = $_POST['query_behavior'] ?? 'single';
    if ($queryBehavior !== 'demo_all') {
        $queryBehavior = 'single';
    }

    if ($ownerInput === '') {
        $errors[] = 'Owner query is required.';
    }

    if (empty($errors)) {
        try {
            if ($mode === 'vuln') {
                if ($queryBehavior === 'demo_all') {
                    $executedQuery = "SELECT username, fullname, description FROM account ORDER BY username ASC";
                    $query = $pdo->query($executedQuery);
                    $results = $query->fetchAll();
                } else {
                    $executedQuery = "SELECT username, fullname, description FROM account WHERE username = '" . $ownerInput . "' ORDER BY username ASC";
                    $query = $pdo->query($executedQuery);
                    $results = $query->fetchAll();
                }
            } else {
                $executedQuery = 'SELECT username, fullname, description FROM account WHERE username = :owner ORDER BY username ASC';
                $stmt = $pdo->prepare($executedQuery);
                $stmt->execute(['owner' => $ownerInput]);
                $results = $stmt->fetchAll();
            }

            $success = true;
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
    <title>SQLi Lab - ATT-4 Profile Lookup - SocialNet</title>
    <link rel="stylesheet" href="/css/setting.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/menubar.php'; ?>

    <div class="container">
        <div class="settings-header">
            <h1>SQL Injection Lab: ATT-4</h1>
            <p>Simulate a public profile lookup and compare the intended single-profile result with an unsafe broader result set.</p>
        </div>

        <div class="settings-content">
            <div class="mode-switch">
                <a href="/socialnet/search-lab.php?mode=vuln" class="mode-link<?php echo $mode === 'vuln' ? ' mode-link-active' : ''; ?>">Vulnerable Mode</a>
                <a href="/socialnet/search-lab.php?mode=fixed" class="mode-link<?php echo $mode === 'fixed' ? ' mode-link-active' : ''; ?>">Fixed Mode</a>
            </div>

            <div class="info-box">
                <h3>Lab setup</h3>
                <p>Current session user: <strong><?php echo htmlspecialchars($currentAccount['username'] ?? 'unknown', ENT_QUOTES, 'UTF-8'); ?></strong>. This page models a profile lookup endpoint that should return one public profile by <code>owner</code>. In vulnerable mode the owner input is merged into a raw <code>SELECT</code> string. In fixed mode it uses a parameterized query.</p>
            </div>

            <div class="info-box">
                <h3>Quick Test Presets</h3>
                <p>Use these helpers to fill the ATT-4 form with safe sample values and switch between the single-user path and the built-in demo-all path.</p>
                <div class="preset-actions">
                    <button type="button" class="preset-btn" onclick="applyAtt4Preset('single')">Preset: Search One User</button>
                    <button type="button" class="preset-btn" onclick="applyAtt4Preset('all')">Preset: Show All Users</button>
                    <button type="button" class="preset-btn" onclick="clearAtt4Preset()">Clear ATT-4 Inputs</button>
                </div>
            </div>

            <div class="info-box">
                <h3>Column Count Discussion</h3>
                <p>This ATT-4 lab uses a three-column profile lookup: <code>username</code>, <code>fullname</code>, and <code>description</code>. In real UNION-based SQL injection, attackers often first learn how many columns the original query returns before trying to broaden the result set.</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <div class="alert-icon">✓</div>
                    <div class="alert-content">
                        <div class="alert-title">Query executed</div>
                        <div>Review the result cards below to compare how many users were returned.</div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <div class="alert-icon">⚠️</div>
                    <div class="alert-content">
                        <div class="alert-title">Execution error</div>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="/socialnet/search-lab.php?mode=<?php echo urlencode($mode); ?>">
                <div class="form-section">
                    <div class="form-group">
                        <label for="owner" class="form-label">
                            <span class="form-label-icon">🔎</span>
                            Owner
                        </label>
                        <div class="form-description">
                            This field represents the public profile owner you want to look up. In vulnerable mode the server merges it directly into the SQL string.
                        </div>
                        <input
                            id="owner"
                            name="owner"
                            type="text"
                            value="<?php echo htmlspecialchars($ownerInput, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="alice, bob, charlie..."
                            class="lab-input"
                            autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="query_behavior" class="form-label">
                            <span class="form-label-icon">🧭</span>
                            Demo Behavior
                        </label>
                        <div class="form-description">
                            Use <strong>Profile lookup</strong> for the intended single-profile path. Use <strong>Demo: expanded result set</strong> in vulnerable mode to demonstrate the ATT-4 impact without relying on a real exploit string.
                        </div>
                        <select id="query_behavior" name="query_behavior" class="lab-input">
                            <option value="single"<?php echo $queryBehavior === 'single' ? ' selected' : ''; ?>>Profile lookup</option>
                            <option value="demo_all"<?php echo $queryBehavior === 'demo_all' ? ' selected' : ''; ?>>Demo: expanded result set</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <span>🧪</span>
                            Run ATT-4 Query
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/socialnet/index.php'">
                            <span>🏠</span>
                            Back to Home
                        </button>
                    </div>
                </div>
            </form>

            <?php if ($executedQuery !== ''): ?>
                <div class="query-panel">
                    <div class="query-title">Executed SQL</div>
                    <pre class="query-preview"><?php echo htmlspecialchars($executedQuery, ENT_QUOTES, 'UTF-8'); ?></pre>
                </div>
            <?php endif; ?>

            <div class="query-panel">
                <div class="query-title">Reference Queries</div>
                <pre class="query-preview">Vulnerable:
SELECT username, fullname, description FROM account WHERE username = '&lt;owner_input&gt;' ORDER BY username ASC

Vulnerable broader-result outcome:
SELECT username, fullname, description FROM account ORDER BY username ASC

Fixed:
SELECT username, fullname, description FROM account WHERE username = :owner ORDER BY username ASC</pre>
            </div>

            <div class="query-panel">
                <div class="query-title">Returned Records</div>
                <p class="query-preview">Expected: 1 profile. Observed: <?php echo count($results); ?> record(s) returned.</p>
                <?php if (empty($results)): ?>
                    <p class="query-preview">No rows returned yet. Run the profile lookup above to inspect the result set.</p>
                <?php else: ?>
                    <div class="account-grid">
                        <?php foreach ($results as $result): ?>
                            <div class="account-card">
                                <div class="account-name"><?php echo htmlspecialchars($result['fullname'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="account-username">@<?php echo htmlspecialchars($result['username'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="account-description"><?php echo htmlspecialchars($result['description'] ?? 'No bio set', ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="query-panel">
                <div class="query-title">Mitigation Notes</div>
                <pre class="query-preview">Primary defense:
- Parameterized queries / prepared statements

Secondary defenses:
- Input validation on owner
- Reduced SQL error disclosure
- Request filtering / WAF such as ModSecurity</pre>
            </div>
        </div>
    </div>

    <script>
        function applyAtt4Preset(kind) {
            const owner = document.getElementById('owner');
            const behavior = document.getElementById('query_behavior');

            if (!owner || !behavior) {
                return;
            }

            owner.value = 'alice';
            behavior.value = kind === 'all' ? 'demo_all' : 'single';
        }

        function clearAtt4Preset() {
            const owner = document.getElementById('owner');
            const behavior = document.getElementById('query_behavior');

            if (!owner || !behavior) {
                return;
            }

            owner.value = '';
            behavior.value = 'single';
        }
    </script>
</body>
</html>
