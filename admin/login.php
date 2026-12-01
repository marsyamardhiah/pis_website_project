<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // Prepared statement — never concatenate user input into SQL
        $stmt = $pdo->prepare('SELECT user_id, username, password_hash, full_name, role FROM admin_users WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true); // prevent session fixation
            $_SESSION['admin_id']   = $admin['user_id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$page_title = 'Staff Login';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="pis-login">
    <div class="pis-search-panel">
        <div class="pis-search-panel-head">STAFF SIGN-IN</div>
        <div class="pis-login-body">
            <h1>Staff / Admin Login</h1>
            <p class="pis-muted">For station staff and administrators only. Passengers don't need an account.</p>

            <?php if ($error): ?>
                <div class="pis-alert-list"><div class="pis-alert-item is-critical">
                    <span class="pis-alert-level">Error</span>
                    <p class="pis-alert-msg"><?= htmlspecialchars($error) ?></p>
                </div></div>
            <?php endif; ?>

            <form method="post" action="login.php" class="pis-login-form" novalidate>
                <div class="pis-field">
                    <label for="username">Username</label>
                    <input type="text" class="pis-input" id="username" name="username" autocomplete="username" required
                           value="<?= htmlspecialchars($username) ?>">
                </div>
                <div class="pis-field">
                    <label for="password">Password</label>
                    <input type="password" class="pis-input" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn-signal">Log In</button>
            </form>

            <p class="pis-muted pis-login-note">
                Demo account — username: <code>admin</code>, password: <code>admin123</code>
                (change this before submitting the final project).
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
