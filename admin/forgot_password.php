<?php
/**
 * "Forgot password?" from the login page.
 * There is no email, so this sends a reset request to the administrators:
 * they see it on Staff Accounts, set a temporary password and give it to the
 * person, who must choose their own new password when they next sign in.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Already signed in: nothing to reset here
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$sent = false;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');

    if ($username === '') {
        $error = 'Please enter your username.';
    } else {
        // Prepared statement — never concatenate user input into SQL
        $stmt = $pdo->prepare('UPDATE admin_users SET reset_requested_at = ? WHERE username = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $username]);

        // Same answer whether or not the username exists, so this page can't
        // be used to find out which usernames are real
        $sent = true;
    }
}

$page_title = 'Forgot Password';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pis-login">
    <div class="pis-search-panel">
        <div class="pis-search-panel-head">STAFF SIGN-IN</div>
        <div class="pis-login-body">
            <h1>Forgot Password</h1>

            <?php if ($sent): ?>
                <div class="pis-alert-list"><div class="pis-alert-item">
                    <span class="pis-alert-level">Sent</span>
                    <p class="pis-alert-msg">
                        If an account with that username exists, the administrators have been asked to reset it.
                        An administrator will give you a temporary password in person. When you sign in with it,
                        you will choose your own new password.
                    </p>
                </div></div>
                <a href="login.php" class="btn-signal">&larr; Back to Login</a>
            <?php else: ?>
                <p class="pis-muted">
                    Enter your username to ask an administrator to reset your password.
                </p>

                <?php if ($error): ?>
                    <div class="pis-alert-list"><div class="pis-alert-item is-critical">
                        <span class="pis-alert-level">Error</span>
                        <p class="pis-alert-msg"><?= htmlspecialchars($error) ?></p>
                    </div></div>
                <?php endif; ?>

                <form method="post" action="forgot_password.php" class="pis-login-form" novalidate>
                    <div class="pis-field">
                        <label for="username">Username</label>
                        <input type="text" class="pis-input" id="username" name="username" autocomplete="username" required
                               value="<?= htmlspecialchars($username) ?>">
                    </div>
                    <button type="submit" class="btn-signal">Send Reset Request</button>
                    <a href="login.php" class="btn-ghost">&larr; Back to Login</a>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
