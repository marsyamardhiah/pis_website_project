<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login(); // <-- every admin page must call this before any HTML output

$is_admin = ($_SESSION['admin_role'] ?? '') === 'admin';

// One figure per area, shown on its card
$counts = $pdo->query("
    SELECT (SELECT COUNT(*) FROM trains)      AS trains,
           (SELECT COUNT(*) FROM alerts)      AS alerts,
           (SELECT COUNT(*) FROM stations)    AS stations,
           (SELECT COUNT(*) FROM admin_users) AS users,
           (SELECT COUNT(*) FROM admin_users WHERE reset_requested_at IS NOT NULL) AS resets,
           (SELECT COUNT(*) FROM schedules WHERE status IN ('delayed', 'cancelled')) AS disrupted,
           (SELECT COUNT(*) FROM feedback)    AS feedback,
           (SELECT COUNT(*) FROM feedback WHERE status = 'unread')   AS feedback_unread,
           (SELECT COUNT(*) FROM feedback WHERE status <> 'replied') AS feedback_unreplied
")->fetch();

if ($counts['feedback'] == 0) {
    $feedback_text = 'No messages from passengers yet.';
} elseif ($counts['feedback_unreplied'] == 0) {
    $feedback_text = 'Every message has been replied to.';
} else {
    $feedback_text = (int)$counts['feedback_unread'] . ' unread, ' . (int)$counts['feedback_unreplied'] . ' not replied yet.';
}

$tiles = [
    ['manage_trains.php',   'Trains',          $counts['trains'],   'Add, edit or remove train services.'],
    ['manage_alerts.php',   'Delays & Alerts', $counts['alerts'],   (int)$counts['disrupted'] . ' stop(s) currently delayed or cancelled.'],
    ['manage_stations.php', 'Stations',        $counts['stations'], 'Stations and their platform counts.'],
    ['manage_feedback.php', 'Feedback',        $counts['feedback'], $feedback_text],
];
if ($is_admin) {
    $tiles[] = ['manage_users.php', 'Staff Accounts', $counts['users'], 'Who can sign in to this staff area.'];
}

$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="pis-board-heading">
    <h2>Welcome, <?= htmlspecialchars(current_admin_name()) ?></h2>
    <span class="pis-muted">Signed in as <?= $is_admin ? 'Administrator' : 'Staff' ?> &middot; <a href="change_password.php" class="pis-link">Change password</a></span>
</div>

<?php if ($is_admin && $counts['resets'] > 0): ?>
    <div class="pis-alert-list pis-section"><div class="pis-alert-item is-warning">
        <span class="pis-alert-level">Action</span>
        <p class="pis-alert-msg">
            <?= (int)$counts['resets'] ?> password reset request<?= $counts['resets'] > 1 ? 's' : '' ?> waiting.
            <a href="manage_users.php" class="pis-link">Review in Staff Accounts &rarr;</a>
        </p>
    </div></div>
<?php endif; ?>

<section class="pis-section">
    <div class="pis-admin-tiles">
        <?php foreach ($tiles as [$href, $title, $count, $text]): ?>
            <a class="pis-admin-tile" href="<?= $href ?>">
                <span class="pis-admin-tile-count"><?= (int)$count ?></span>
                <span class="pis-admin-tile-title"><?= htmlspecialchars($title) ?></span>
                <span class="pis-admin-tile-text"><?= htmlspecialchars($text) ?></span>
                <span class="pis-admin-tile-cta">Manage &rarr;</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
