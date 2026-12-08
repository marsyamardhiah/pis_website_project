<?php
/**
 * Change your own password.
 * Anyone who signs in with a weak password is sent here by require_login()
 * and cannot open any other staff page until they choose a strong one.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

$stmt = $pdo->prepare('SELECT username, password_hash FROM admin_users WHERE user_id = ?');
$stmt->execute([$_SESSION['admin_id']]);
$me = $stmt->fetch();

if (!$me) {
    // The account was deleted while signed in
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// Why they were sent here: 'temporary' (password set by an admin) or 'weak'
$forced_reason = $_SESSION['must_change_password'] ?? '';
$forced = !empty($forced_reason);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current === '' || $new === '' || $confirm === '') {
        $error = 'Please fill in all three fields.';
    } elseif (!password_verify($current, $me['password_hash'])) {
        $error = 'Your current password is incorrect.';
    } elseif ($new !== $confirm) {
        $error = 'The new passwords do not match.';
    } elseif ($new === $current) {
        $error = 'The new password must be different from your current one.';
    } elseif (($weak = password_weakness($new, $me['username'])) !== '') {
        $error = $weak;
    } else {
        // Prepared statement — never concatenate user input into SQL
        // Their own password now: no longer temporary, and any reset request is done
        $stmt = $pdo->prepare('UPDATE admin_users SET password_hash = ?, must_change_password = 0, reset_requested_at = NULL WHERE user_id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);

        unset($_SESSION['must_change_password']);
        session_regenerate_id(true);
        $_SESSION['password_changed'] = true;
        header('Location: change_password.php');
        exit;
    }
}

$changed = !empty($_SESSION['password_changed']);
unset($_SESSION['password_changed']);

$page_title = 'Change Password';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pis-login">
    <div class="pis-search-panel">
        <div class="pis-search-panel-head">ACCOUNT SECURITY</div>
        <div class="pis-login-body">
            <h1>Change Password</h1>

            <?php if ($changed): ?>
                <div class="pis-alert-list"><div class="pis-alert-item">
                    <span class="pis-alert-level">Done</span>
                    <p class="pis-alert-msg">Your password has been changed.</p>
                </div></div>
                <a href="dashboard.php" class="btn-signal">Continue to Dashboard</a>
            <?php else: ?>
                <p class="pis-muted">Use a strong password that you don't use anywhere else.</p>

                <?php if ($forced): ?>
                    <div class="pis-alert-list"><div class="pis-alert-item is-warning">
                        <span class="pis-alert-level">Warning</span>
                        <p class="pis-alert-msg">
                            <?php if ($forced_reason === 'temporary'): ?>
                                You signed in with a temporary password from an administrator. Please choose your own new password before you continue.
                            <?php else: ?>
                                Your password is not strong enough. Please change it before you continue.
                            <?php endif; ?>
                        </p>
                    </div></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="pis-alert-list"><div class="pis-alert-item is-critical">
                        <span class="pis-alert-level">Error</span>
                        <p class="pis-alert-msg"><?= htmlspecialchars($error) ?></p>
                    </div></div>
                <?php endif; ?>

                <form method="post" action="change_password.php" class="pis-login-form" novalidate>
                    <div class="pis-field">
                        <label for="current_password"><?= $forced_reason === 'temporary' ? 'Temporary Password' : 'Current Password' ?></label>
                        <input type="password" class="pis-input" id="current_password" name="current_password" autocomplete="current-password" required>
                    </div>
                    <div class="pis-field">
                        <label for="new_password">New Password</label>
                        <input type="password" class="pis-input" id="new_password" name="new_password" autocomplete="new-password" required
                               aria-describedby="pisPwRules" data-pis-pw-check="pisPwRules" data-pis-pw-generate="confirm_password">
                        <ul class="pis-pw-rules" id="pisPwRules">
                            <?php foreach (password_rules() as $pattern => $label): ?>
                                <li data-pis-rule="<?= htmlspecialchars($pattern) ?>"><?= htmlspecialchars(ucfirst($label)) ?></li>
                            <?php endforeach; ?>
                            <li data-pis-rule-not="<?= htmlspecialchars($me['username']) ?>">Does not contain your username</li>
                        </ul>
                    </div>
                    <div class="pis-field">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" class="pis-input" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn-signal">Change Password</button>
                    <?php if (!$forced): ?>
                        <a href="dashboard.php" class="btn-ghost">&larr; Dashboard</a>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
