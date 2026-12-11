<?php
/**
 * Staff area navigation.
 * header.php includes this automatically for every page in admin/, in place
 * of the passenger menu and phone tab bar — admin pages keep using the
 * normal `require header.php` pattern.
 *
 * Not signed in (login page): just the brand and a way back to the public site.
 * Signed in: the admin pages, who is signed in, and Log Out.
 */
$pis_staff_signed_in = function_exists('is_logged_in') && is_logged_in();
$pis_staff_is_admin  = ($_SESSION['admin_role'] ?? '') === 'admin';

$pis_staff_links = [
    'dashboard.php'       => 'Dashboard',
    'manage_trains.php'   => 'Trains',
    'manage_alerts.php'   => 'Delays &amp; Alerts',
    'manage_stations.php' => 'Stations',
    'manage_feedback.php' => 'Feedback',
];
if ($pis_staff_is_admin) {
    $pis_staff_links['manage_users.php'] = 'Staff Accounts';
}
?>
<nav class="pis-navbar pis-staff-bar" aria-label="Staff navigation">
    <div class="pis-container pis-navbar-inner">
        <a class="pis-brand" href="<?= $pis_base ?>/admin/<?= $pis_staff_signed_in ? 'dashboard.php' : 'login.php' ?>">
            <svg class="pis-brand-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="5" y="3" width="14" height="13" rx="4" />
                <line x1="5" y1="10" x2="19" y2="10" />
                <circle cx="9" cy="19" r="1.6" fill="currentColor" stroke="none" />
                <circle cx="15" cy="19" r="1.6" fill="currentColor" stroke="none" />
                <line x1="7" y1="16" x2="5.5" y2="19" />
                <line x1="17" y1="16" x2="18.5" y2="19" />
            </svg>
            <span class="pis-brand-mark">PIS</span><span class="pis-brand-sub">Staff</span>
        </a>

        <?php if ($pis_staff_signed_in): ?>
            <button type="button" class="pis-nav-toggle" id="pisNavToggle" aria-expanded="false" aria-controls="pisNavMenu" aria-label="Toggle staff navigation">
                <span></span><span></span><span></span>
            </button>

            <ul class="pis-nav-menu" id="pisNavMenu">
                <?php foreach ($pis_staff_links as $file => $label): ?>
                    <?php $here = $pis_current_page === $file; ?>
                    <li><a class="pis-nav-link<?= $here ? ' is-active' : '' ?>"<?= $here ? ' aria-current="page"' : '' ?> href="<?= $pis_base ?>/admin/<?= $file ?>"><?= $label ?></a></li>
                <?php endforeach; ?>
                <li class="pis-staff-user">
                    <span class="pis-staff-user-name"><?= htmlspecialchars(current_admin_name()) ?></span>
                    <span class="pis-staff-role"><?= $pis_staff_is_admin ? 'Admin' : 'Staff' ?></span>
                </li>
                <li><a class="pis-nav-link" href="<?= $pis_base ?>/public/index.php">View Site</a></li>
                <li><a class="pis-nav-link pis-logout-link" href="<?= $pis_base ?>/admin/logout.php">Log Out</a></li>
            </ul>
        <?php else: ?>
            <a class="pis-nav-link" href="<?= $pis_base ?>/public/index.php">&larr; Passenger site</a>
        <?php endif; ?>
    </div>
</nav>
