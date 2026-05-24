# Security Analysis Report - SocialNet Project Application

**Name:** ____________________  
**StudentID:** ____________________

---

## Executive Summary

### Target Application: SocialNet Project

SocialNet Project is a PHP and MySQL based social networking web application. The application allows users to sign in, view the home page, browse other user profiles, edit their own profile description, and sign out. It also contains an administrative user-creation page and several in-project security lab pages.

The application uses PHP sessions for authentication and MySQL for data storage. This report analyzes both the main application flow and the dedicated in-project lab pages that demonstrate insecure patterns for educational purposes.

### Pages and Features

| Page | URL | Function |
|---|---|---|
| Sign In Page | `/socialnet/signin.php` | Allows users to log in with username and password |
| Home Page | `/socialnet/index.php` | Displays current user information and links to other users |
| Profile Page | `/socialnet/profile.php?owner=` | Displays a selected user's profile and description |
| Setting Page | `/socialnet/setting.php` | Allows authenticated users to update their profile description |
| About Page | `/socialnet/about.php` | Displays static student information |
| Sign Out Page | `/socialnet/signout.php` | Logs the user out and resets the session |
| Admin New User Page | `/admin/newuser.php` | Allows creation of new user accounts |
| Discover Page | `/socialnet/discover.php` | ATT-1 in-project path for unauthorized profile access testing |
| Profile Reward Page | `/socialnet/profile-reward.php` | ATT-2 in-project CSRF lure for bio updates |
| Bonus Page | `/socialnet/bonus.php` | ATT-3 in-project CSRF lure for account creation |
| SQLi ATT-3 Lab | `/socialnet/setting-lab.php` | Demonstrates merged vs parameterized `UPDATE` behavior |
| SQLi ATT-4 Lab | `/socialnet/search-lab.php` | Demonstrates merged vs parameterized `SELECT` behavior |
| SQLi ATT-5 Lab | `/socialnet/signin-lab.php` | Demonstrates merged authentication lookup behavior |
| Hash Helper | `/socialnet/hash-lab.php` | Generates password hashes for ATT-5 explanation |
| ATT-6 Walkthrough | `/socialnet/xss-lab.php` | Stored XSS explanation and vulnerable/fixed output comparison |
| ATT-7 Walkthrough | `/socialnet/session-fixation-lab.php` | Session fixation explanation and session ID lifecycle comparison |

### Source Code Repository

GitHub repository: `[Insert your real GitHub repository link here]`  
Working branch used for analysis: `main`

### Summary of Security Analysis

The analysis identified multiple security weaknesses and intentionally vulnerable in-project lab pages. The most important issues are:

- broken access control in profile access
- missing CSRF protection on state-changing actions
- SQL injection patterns in dedicated lab pages
- stored XSS risk as demonstrated by the ATT-6 walkthrough
- session lifecycle weakness as demonstrated by the ATT-7 walkthrough

The application also includes several secure patterns already in place, such as:

- `password_hash()` and `password_verify()` in account creation and sign-in
- `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` in the main profile render path
- `session_regenerate_id(true)` in the main sign-in flow

---

## Overall Security Posture

| Finding Code | Type | Related Pages | Severity | Status |
|---|---|---|---|---|
| ATT-1 | Broken Access Control / IDOR-style access | `/socialnet/profile.php`, `/socialnet/discover.php` | High | Present in app flow |
| ATT-2 | CSRF on profile update | `/socialnet/setting.php`, `/socialnet/profile-reward.php` | Medium | Present in app flow |
| ATT-3 | CSRF on account creation | `/admin/newuser.php`, `/socialnet/bonus.php` | High | Present in app flow |
| SQLI-ATT-3 | SQL Injection in `UPDATE` logic | `/socialnet/setting-lab.php` | High | Lab page |
| SQLI-ATT-4 | SQL Injection in `SELECT` logic | `/socialnet/search-lab.php` | High | Lab page |
| SQLI-ATT-5 | SQL Injection affecting authentication lookup | `/socialnet/signin-lab.php` | High | Lab page |
| ATT-6 | Stored XSS and session risk | `/socialnet/setting.php`, `/socialnet/profile.php`, `/socialnet/xss-lab.php` | Medium | Walkthrough and fixed production render |
| ATT-7 | Session fixation | `/socialnet/signin.php`, `/socialnet/signin-lab.php`, `/socialnet/session-fixation-lab.php` | Medium | Walkthrough; fixed production sign-in |

---

## Finding ATT-1: Unauthorized Profile Access

### Description

The application allows an authenticated user to access another user's profile by controlling the `owner` query parameter. The profile page accepts both direct usernames such as `demo12345` and predictable identifiers such as `user1`, `user2`, and `user3`.

### Severity

**High**. The issue exposes profile data to users who should not be authorized to view another account's profile content.

### Attack Vector Specification

1. Sign in as a normal user.
2. Open `/socialnet/discover.php` or manually edit `/socialnet/profile.php?owner=...`.
3. Access another profile using either a real username or an enumerated `userX` token.
4. Confirm that the victim profile is displayed.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- The application checks only whether the requester is logged in.
- The application does not verify whether the requester is authorized to view the target profile.
- The use of predictable identifiers such as `user1`, `user2`, and `user3` increases enumeration risk.

**Code-level cause**

File: `public/socialnet/profile.php`

The page accepts a user-controlled `owner` parameter:

```php
$ownerToken = trim($_GET['owner'] ?? '');
```

It resolves predictable `userX` values and loads another account:

```php
if (preg_match('/^user(\d+)$/i', $ownerToken, $matches)) {
    $ownerIndex = (int) $matches[1];
}
```

Then it loads a profile without an authorization check:

```php
$stmt = $pdo->prepare('SELECT username, fullname, description FROM account WHERE username = :username LIMIT 1');
$stmt->execute(['username' => $ownerToken]);
```

The logic trusts `owner` and returns the target profile even when the current session user should not have access.

#### Suggested Fix

- Enforce authorization checks before loading any requested profile.
- Restrict profile access to the logged-in user unless a valid sharing rule exists.
- Avoid predictable user tokens such as `user1`, `user2`, and `user3`.

Example safer pattern:

```php
$stmt = $pdo->prepare('SELECT username, fullname, description FROM account WHERE id = :id LIMIT 1');
$stmt->execute(['id' => (int) $_SESSION['account_id']]);
```

---

## Finding ATT-2: CSRF on Profile Bio Update

### Description

The profile bio update endpoint accepts authenticated `POST` requests without validating a CSRF token. A forged request can change the logged-in victim's bio without using the legitimate settings form.

### Severity

**Medium**. The issue allows unauthorized changes to profile content but does not by itself expose or delete all application data.

### Attack Vector Specification

1. Sign in as the victim.
2. Confirm the current bio on `/socialnet/profile.php`.
3. Open `/socialnet/profile-reward.php`.
4. Submit the reward form.
5. Return to `/socialnet/profile.php` and confirm that the bio changed.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- The server trusts the session cookie alone for the profile update action.
- The application does not distinguish legitimate requests from forged requests.
- No anti-CSRF token or origin validation is used.

**Code-level cause**

File: `public/socialnet/setting.php`

The endpoint processes user input and updates the profile directly:

```php
$update = $pdo->prepare('UPDATE account SET description = :description WHERE id = :id');
$update->execute([
    'description' => $description,
    'id' => $accountId,
]);
```

This SQL is parameterized correctly against SQL injection, but there is no CSRF token check before the update runs.

#### Suggested Fix

- Generate a CSRF token in the session.
- Include the CSRF token as a hidden field in the legitimate form.
- Validate the token on every state-changing `POST` request.
- Add `SameSite=Lax` or `SameSite=Strict` to the session cookie as a defense-in-depth measure.

Example:

```php
if (
    empty($_SESSION['csrf_token']) ||
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('CSRF validation failed.');
}
```

---

## Finding ATT-3: CSRF on Account Creation

### Description

The account creation endpoint accepts predictable `POST` data and creates a new account without validating a CSRF token. The in-project lure page demonstrates that account creation can be triggered from outside the intended administrative workflow.

### Severity

**High**. Unauthorized account creation can be used to introduce attacker-controlled accounts into the system and weaken overall access control.

### Attack Vector Specification

1. Open `/socialnet/bonus.php`.
2. Enter starter account details.
3. Submit the page.
4. The page posts to `/admin/newuser.php`.
5. Verify the created account by signing in through `/socialnet/signin.php`.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- Account creation is a sensitive state-changing action.
- The endpoint accepts browser `POST` requests with predictable fields.
- No CSRF token is checked to verify the origin of the request.

**Code-level cause**

File: `public/admin/newuser.php`

The server receives form fields and inserts the account:

```php
$ins = $pdo->prepare('INSERT INTO account (username, fullname, password, description) VALUES (:username, :fullname, :password, :description)');
$ins->execute([
    'username' => $username,
    'fullname' => $fullname,
    'password' => $hash,
    'description' => $description,
]);
```

The query is parameterized correctly, but there is no anti-CSRF validation before user creation occurs.

#### Suggested Fix

- Add CSRF token generation and validation to the account creation form.
- Require explicit authentication and, if the system supports roles, enforce administrator authorization.
- Set `SameSite` on session cookies to reduce cross-site request exposure.

---

## Finding SQLI-ATT-3: SQL Injection in Profile Update Logic

### Description

The dedicated ATT-3 SQLi lab page demonstrates how user-controlled input can be merged into an `UPDATE` query and change the intended target of the profile update.

### Severity

**High**. If such logic existed in production, it could modify another user's profile or apply unintended updates across multiple accounts.

### Attack Vector Specification

1. Open `/socialnet/setting-lab.php?mode=vuln`.
2. Choose `Target one user` or `Demo: all users`.
3. Submit the form.
4. Review `Executed SQL` and `Affected Accounts`.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- User data is inserted directly into SQL text.
- SQL structure and input data are not separated.
- The scope of the `UPDATE` can be altered by unsafe query construction.

**Code-level cause**

File: `public/socialnet/setting-lab.php`

In vulnerable mode, the page builds SQL by string concatenation:

```php
$labExecutedQuery = "UPDATE account SET description = '" . $labDescription . "' WHERE username = '" . $labTargetUsername . "'";
$labRowsAffected = $pdo->exec($labExecutedQuery);
```

For the broader built-in demo path:

```php
$labExecutedQuery = "UPDATE account SET description = '" . $labDescription . "' ORDER BY username ASC";
```

#### Suggested Fix

- Replace string-built SQL with parameterized queries.
- Treat user input as data only.
- Validate input format and avoid disclosing raw database errors.

Secure example:

```php
$update = $pdo->prepare('UPDATE account SET description = :description WHERE username = :target_username');
$update->execute([
    'description' => $labDescription,
    'target_username' => $labTargetUsername,
]);
```

---

## Finding SQLI-ATT-4: SQL Injection in Profile Lookup Logic

### Description

The dedicated ATT-4 SQLi lab page demonstrates how a public profile lookup can return a broader result set when the `owner` input is merged directly into a `SELECT` query.

### Severity

**High**. If the pattern existed in production, it could disclose multiple user records rather than the single intended profile.

### Attack Vector Specification

1. Open `/socialnet/search-lab.php?mode=vuln`.
2. Run `Profile lookup` to return one user.
3. Run `Demo: expanded result set` to show broader disclosure.
4. Compare with `/socialnet/search-lab.php?mode=fixed`.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- The lookup query trusts user-controlled input in the `owner` field.
- The database query is built as a string instead of using parameter binding.
- The intended result set can expand beyond the target profile.

**Code-level cause**

File: `public/socialnet/search-lab.php`

In vulnerable mode, the page builds the query like this:

```php
$executedQuery = "SELECT username, fullname, description FROM account WHERE username = '" . $ownerInput . "' ORDER BY username ASC";
$query = $pdo->query($executedQuery);
```

For the broader lab outcome:

```php
$executedQuery = "SELECT username, fullname, description FROM account ORDER BY username ASC";
```

#### Suggested Fix

- Use prepared statements with named parameters.
- Validate the owner field format.
- Avoid returning raw SQL error messages to users.
- ModSecurity or a WAF can help, but they do not replace prepared statements.

Secure example:

```php
$stmt = $pdo->prepare('SELECT username, fullname, description FROM account WHERE username = :owner ORDER BY username ASC');
$stmt->execute(['owner' => $ownerInput]);
```

---

## Finding SQLI-ATT-5: SQL Injection Affecting Authentication Lookup

### Description

The dedicated ATT-5 SQLi lab page demonstrates how unsafe username lookup affects the row selected during authentication. The page also compares this behavior with a fixed parameterized query and a controlled forged-row demonstration.

### Severity

**High**. If the vulnerable pattern existed in production, it could undermine authentication integrity by allowing the application to verify credentials against an unintended row.

### Attack Vector Specification

1. Generate a password hash using `/socialnet/hash-lab.php`.
2. Open `/socialnet/signin-lab.php?mode=vuln`.
3. Test normal lookup or the controlled forged-row behavior.
4. Compare `Selected Row`, `Verification Result`, and `Authentication Outcome`.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- Authentication has two stages: row selection and password verification.
- If the row selection stage is unsafe, the remaining authentication logic can be applied to an unintended account row.
- Trusting a merged SQL lookup weakens the entire login process.

**Code-level cause**

File: `public/socialnet/signin-lab.php`

The vulnerable lookup is built as:

```php
$executedQuery = "SELECT id, username, fullname, password FROM account WHERE username = '" . $username . "' LIMIT 1";
$query = $pdo->query($executedQuery);
$selectedAccount = $query->fetch();
```

Then the application verifies the password against the selected row:

```php
$verifyResult = password_verify($password, $selectedAccount['password']);
```

#### Suggested Fix

- Use parameterized queries for account lookup.
- Keep login failure messages generic.
- Do not expose raw database errors.
- Regenerate the session ID after successful login.

Secure example:

```php
$stmt = $pdo->prepare('SELECT id, username, fullname, password FROM account WHERE username = :username LIMIT 1');
$stmt->execute(['username' => $username]);
$selectedAccount = $stmt->fetch();
```

---

## Finding ATT-6: Stored XSS and Session Risk

### Description

The ATT-6 walkthrough demonstrates how a stored profile bio could become a stored XSS issue if the application printed user-controlled content directly into HTML without output encoding. The current production profile page already uses safe output encoding, but the lab page shows the vulnerable render path and the fixed render path side by side.

### Severity

**Medium**. Stored XSS can seriously affect confidentiality and integrity. In the current repository, the production profile page is already fixed, so the lab page serves as a secure explanation of the risk rather than a live exploit path.

### Attack Vector Specification

1. Save profile text through `/socialnet/setting.php`.
2. Open `/socialnet/xss-lab.php`.
3. Compare `Stored Database Value`, `Vulnerable Render Path`, and `Fixed Render Path`.
4. Review session-risk mitigation notes.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- Stored user input becomes dangerous when it is rendered as raw HTML.
- If output encoding is missing, browser-parsed markup or script can execute.
- If the session cookie is not protected with `HttpOnly`, script-based access to session cookies becomes a greater risk.

**Code-level cause**

File: `public/socialnet/profile.php`

The current production render path is already safe:

```php
<?php echo htmlspecialchars($account['description'], ENT_QUOTES, 'UTF-8'); ?>
```

The ATT-6 walkthrough page explains that removing this encoding would create the stored XSS sink.

#### Suggested Fix

- Apply `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` or equivalent HTML encoding when rendering user-controlled data.
- Escape special characters so user input remains plain text instead of executable markup.
- Set session cookies with `HttpOnly` and `SameSite=Lax` or `SameSite=Strict`.

Secure example:

```php
echo htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8');
```

---

## Finding ATT-7: Session Fixation

### Description

The ATT-7 walkthrough compares a vulnerable login flow that keeps the same guest session identifier after authentication with a fixed flow that regenerates the session ID. The main production sign-in page is already fixed.

### Severity

**Medium**. Session fixation can let an attacker reuse a pre-known session identifier if the application promotes a guest session into an authenticated session without changing the ID.

### Attack Vector Specification

1. Open `/socialnet/session-fixation-lab.php`.
2. Observe the current guest session ID.
3. Open `/socialnet/signin-lab.php?mode=fixed&session_mode=vuln` and log in.
4. Observe that the same session ID is kept in the vulnerable comparison.
5. Repeat with `session_mode=fixed` and observe that a new session ID is generated.

### Root Cause and Suggestion

#### Root Cause

**System-level cause**

- The vulnerability appears when an authenticated session reuses the same guest session identifier.
- A pre-login session ID must never become the final authenticated session ID.

**Code-level cause**

File: `public/socialnet/signin.php`

The production sign-in flow is already fixed:

```php
session_regenerate_id(true);
$_SESSION['account_id'] = $account['id'];
$_SESSION['username'] = $account['username'];
$_SESSION['fullname'] = $account['fullname'];
```

The ATT-7 lab comparison page demonstrates what would happen if `session_regenerate_id(true)` were omitted.

#### Suggested Fix

- Always call `session_regenerate_id(true)` immediately after successful authentication.
- Use `HttpOnly` and `SameSite` session cookie settings.
- Avoid carrying a guest session ID into an authenticated state.

---

## General Mitigation Summary

The development team should apply the following controls consistently across the application:

- enforce authorization checks before returning protected resources
- add CSRF tokens to all state-changing forms and validate them on the server
- use `SameSite=Lax` or `SameSite=Strict` for session cookies
- use `HttpOnly` for session cookies
- encode user-controlled output with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`
- escape special characters and treat user content as plain text
- replace string-built SQL with parameterized queries / prepared statements
- avoid exposing raw database errors to end users
- regenerate session IDs after successful login with `session_regenerate_id(true)`

---

## Conclusion

The security analysis of the SocialNet Project application identified a combination of live application weaknesses and educational in-project lab pages that demonstrate common web security issues. The most significant real weaknesses in the main flow are broken access control and missing CSRF protection, while the SQL injection, stored XSS, and session fixation behaviors are demonstrated through dedicated lab pages and walkthroughs.

To improve the overall security posture of the application, the development team should prioritize:

1. strong authorization checks for profile access
2. CSRF token protection for all state-changing forms
3. prepared statements for every database operation
4. output encoding for all user-controlled content
5. hardened session cookie settings and session ID regeneration

Future improvements should include:

- centralized authentication and authorization middleware
- centralized error handling
- role-based access control for administrative functionality
- regular security testing before deployment
