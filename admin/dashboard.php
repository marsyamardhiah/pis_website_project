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
           (SELECT COUNT(*) FROM schedules WHERE status IN ('delayed', 'cancelled')) AS disrupted
")->fetch();

$tiles = [
    ['manage_trains.php',   'Trains',          $counts['trains'],   'Add, edit or remove train services.'],
    ['manage_alerts.php',   'Delays & Alerts', $counts['alerts'],   (int)$counts['disrupted'] . ' stop(s) currently delayed or cancelled.'],
    ['manage_stations.php', 'Stations',        $counts['stations'], 'Stations and their platform counts.'],
];
if ($is_admin) {
    $tiles[] = ['manage_users.php', 'Staff Accounts', $counts['users'], 'Who can sign in to this staff area.'];
}

$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="pis-board-heading">
    <h2>Welcome, <?= htmlspecialchars(current_admin_name()) ?></h2>
    <span class="pis-muted">Signed in as <?= $is_admin ? 'Administrator' : 'Staff' ?></span>
</div>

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
