<?php
/**
 * Admins: reset the password of another account, e.g. after a
 * "Forgot password?" request (Staff Accounts -> "Reset Password").
 * The admin sets a TEMPORARY password (typed twice, and confirmed with their
 * own current password) and gives it to the person in person; that person
 * must choose their own new password when they next sign in.
 * Your own password is changed on change_password.php.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

// Only admins may change other people's passwords
if (($_SESSION['admin_role'] ?? '') !== 'admin') {
    http_response_code(403);
    $page_title = 'Access Denied';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="pis-empty-state">
        <strong>Access denied</strong>
        Only administrators can reset the passwords of staff accounts.
        <p><a href="dashboard.php" class="btn-ghost">&larr; Dashboard</a></p>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$my_id = (int)$_SESSION['admin_id'];
$target_id = (int)($_GET['id'] ?? 0);

// Your own password: use the normal Change Password page
if ($target_id === $my_id) {
    header('Location: change_password.php');
    exit;
}

$stmt = $pdo->prepare('SELECT user_id, username, full_name, reset_requested_at FROM admin_users WHERE user_id = ?');
$stmt->execute([$target_id]);
$account = $stmt->fetch();

if (!$account) {
    header('Location: manage_users.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $current = $_POST['current_password'] ?? '';

    // The signed-in admin's own password, to confirm it is really them
    $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE user_id = ?');
    $stmt->execute([$my_id]);
    $my_hash = $stmt->fetchColumn();

    if ($new === '' || $confirm === '' || $current === '') {
        $error = 'Please fill in all three fields.';
    } elseif ($my_hash === false || !password_verify($current, $my_hash)) {
        $error = 'Your current password is incorrect.';
    } elseif ($new !== $confirm) {
        $error = 'The new passwords do not match.';
    } elseif (($weak = password_weakness($new, $account['username'])) !== '') {
        $error = $weak;
    } else {
        // Prepared statement — never concatenate user input into SQL
        // Temporary: they must change it at next sign-in. Any reset request is now handled.
        $stmt = $pdo->prepare('UPDATE admin_users SET password_hash = ?, must_change_password = 1, reset_requested_at = NULL WHERE user_id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $target_id]);

        $_SESSION['flash'] = 'Temporary password set for ' . $account['username']
                           . '. Give it to them in person; they must change it when they next sign in.';
        header('Location: manage_users.php');
        exit;
    }
}

$page_title = 'Reset Staff Password';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pis-login">
    <div class="pis-search-panel">
        <div class="pis-search-panel-head">STAFF ACCOUNTS</div>
        <div class="pis-login-body">
            <h1>Reset Password</h1>
            <p class="pis-muted">
                Set a temporary password for <strong><?= htmlspecialchars($account['full_name'] ?? '') ?></strong>
                (<?= htmlspecialchars($account['username']) ?>). They will have to choose their own new
                password the next time they sign in.
            </p>

            <?php if ($account['reset_requested_at']): ?>
                <div class="pis-alert-list"><div class="pis-alert-item is-warning">
                    <span class="pis-alert-level">Request</span>
                    <p class="pis-alert-msg">
                        Reset requested on <?= htmlspecialchars(date('d M Y, H:i', strtotime($account['reset_requested_at']))) ?>.
                        Make sure it is really them before you give out a password.
                    </p>
                </div></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="pis-alert-list"><div class="pis-alert-item is-critical">
                    <span class="pis-alert-level">Error</span>
                    <p class="pis-alert-msg"><?= htmlspecialchars($error) ?></p>
                </div></div>
            <?php endif; ?>

            <form method="post" action="set_password.php?id=<?= (int)$account['user_id'] ?>" class="pis-login-form" novalidate>
                <div class="pis-field">
                    <label for="new_password">Temporary Password</label>
                    <input type="password" class="pis-input" id="new_password" name="new_password" autocomplete="new-password" required
                           aria-describedby="pisPwRules" data-pis-pw-check="pisPwRules" data-pis-pw-generate="confirm_password">
                    <ul class="pis-pw-rules" id="pisPwRules">
                        <?php foreach (password_rules() as $pattern => $label): ?>
                            <li data-pis-rule="<?= htmlspecialchars($pattern) ?>"><?= htmlspecialchars(ucfirst($label)) ?></li>
                        <?php endforeach; ?>
                        <li data-pis-rule-not="<?= htmlspecialchars($account['username']) ?>">Does not contain the username</li>
                    </ul>
                </div>
                <div class="pis-field">
                    <label for="confirm_password">Confirm Temporary Password</label>
                    <input type="password" class="pis-input" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                </div>
                <div class="pis-field">
                    <label for="current_password">Your Current Password</label>
                    <input type="password" class="pis-input" id="current_password" name="current_password" autocomplete="current-password" required
                           placeholder="To confirm it's you">
                </div>
                <button type="submit" class="btn-signal">Set Temporary Password</button>
                <a href="manage_users.php" class="btn-ghost">&larr; Staff Accounts</a>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
