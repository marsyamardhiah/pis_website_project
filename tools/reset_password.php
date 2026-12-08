<?php
/**
 * Emergency password reset — for when no administrator can sign in
 * (for example, the only admin forgot their password).
 *
 * Runs ONLY from the command line on the computer that hosts the site,
 * never from a browser. In a Command Prompt, from the pis-website folder:
 *
 *     C:\xampp\php\php.exe tools\reset_password.php admin
 *
 * It prints a new temporary password for that account. The person must
 * choose their own new password when they next sign in.
 */

// Refuse to run from the web: only someone at the server computer can use this
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$username = trim($argv[1] ?? '');

if ($username === '') {
    fwrite(STDERR, "Usage: php tools/reset_password.php <username>\n\nAccounts:\n");
    foreach ($pdo->query('SELECT username, role FROM admin_users ORDER BY role, username') as $row) {
        fwrite(STDERR, '  ' . $row['username'] . ' (' . $row['role'] . ")\n");
    }
    exit(1);
}

$stmt = $pdo->prepare('SELECT user_id, role FROM admin_users WHERE username = ?');
$stmt->execute([$username]);
$account = $stmt->fetch();

if (!$account) {
    fwrite(STDERR, "No account with the username \"$username\".\n");
    exit(1);
}

/**
 * Random 14-character password with an uppercase letter, a lowercase letter,
 * a number and a symbol (same rules and characters as the "Generate" button).
 * random_int() is cryptographically secure.
 */
function make_temporary_password(int $length = 14): string {
    $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!@#$%^&*?-_+='];
    $all = implode('', $sets);

    $chars = [];
    foreach ($sets as $set) {
        $chars[] = $set[random_int(0, strlen($set) - 1)]; // one of each kind
    }
    while (count($chars) < $length) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }
    for ($i = count($chars) - 1; $i > 0; $i--) {            // shuffle
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }
    return implode('', $chars);
}

do {
    $temporary = make_temporary_password();
} while (stripos($temporary, $username) !== false);

// Prepared statement — never concatenate user input into SQL
$stmt = $pdo->prepare('UPDATE admin_users SET password_hash = ?, must_change_password = 1, reset_requested_at = NULL WHERE user_id = ?');
$stmt->execute([password_hash($temporary, PASSWORD_DEFAULT), $account['user_id']]);

echo "Password reset for \"$username\" ({$account['role']}).\n";
echo "Temporary password: $temporary\n";
echo "They must choose their own new password when they next sign in.\n";
