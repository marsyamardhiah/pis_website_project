<?php
/**
 * Session/auth helper.
 * Every page under /admin should include this AFTER db.php,
 * then call require_login() at the very top (before any HTML output).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['admin_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }

    // Signed in with a weak password: nothing else opens until it is changed
    if (!empty($_SESSION['must_change_password'])
        && basename($_SERVER['SCRIPT_NAME']) !== 'change_password.php') {
        header('Location: change_password.php');
        exit;
    }
}

/**
 * What a strong staff/admin password needs: regex pattern => description.
 * The same list drives the server check below and the live checklist
 * shown while typing on change_password.php.
 */
function password_rules(): array {
    return [
        '.{8,}'        => 'at least 8 characters',
        '[A-Z]'        => 'an uppercase letter (A–Z)',
        '[a-z]'        => 'a lowercase letter (a–z)',
        '[0-9]'        => 'a number (0–9)',
        '[^A-Za-z0-9]' => 'a symbol (e.g. ! @ # $)',
    ];
}

/**
 * Returns '' when the password is strong enough, otherwise a message
 * saying what it is missing.
 */
function password_weakness(string $password, string $username = ''): string {
    $missing = [];
    foreach (password_rules() as $pattern => $label) {
        if (!preg_match('~' . $pattern . '~u', $password)) {
            $missing[] = $label;
        }
    }
    if ($missing) {
        return 'Password is not strong enough. It still needs ' . implode(', ', $missing) . '.';
    }
    if ($username !== '' && stripos($password, $username) !== false) {
        return 'Password must not contain the username.';
    }
    return '';
}

function current_admin_name(): string {
    return $_SESSION['admin_name'] ?? 'Staff';
}
