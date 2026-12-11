<?php
/**
 * Passenger Feedback (staff + admin)
 * Lists the messages sent from the passenger Contact & Feedback page
 * (public/contact.php), newest first.
 *
 * Each message has a status (Unread / Read / Replied) that staff change
 * with one click. "Reply via Gmail" opens Gmail's compose page in a new
 * tab, already addressed to the passenger. Only admins can delete.
 * Every query that touches user input uses a prepared statement.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

$is_admin = ($_SESSION['admin_role'] ?? '') === 'admin';
$statuses = ['unread' => 'Unread', 'read' => 'Read', 'replied' => 'Replied'];
$error = '';

// --- CHANGE STATUS / DELETE (all sent by POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $feedback_id = (int)($_POST['feedback_id'] ?? 0);

    if ($action === 'set_status' && isset($statuses[$_POST['status'] ?? ''])) {
        $stmt = $pdo->prepare('UPDATE feedback SET status = ? WHERE feedback_id = ?');
        $stmt->execute([$_POST['status'], $feedback_id]);
        $_SESSION['flash'] = 'Marked as ' . strtolower($statuses[$_POST['status']]) . '.';
        // Come back to the same message instead of the top of the list
        header('Location: manage_feedback.php#fb-' . $feedback_id);
        exit;
    }

    if ($action === 'delete') {
        if (!$is_admin) {
            $error = 'Only administrators can delete feedback.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM feedback WHERE feedback_id = ?');
            $stmt->execute([$feedback_id]);
            $_SESSION['flash'] = 'Feedback deleted.';
            header('Location: manage_feedback.php');
            exit;
        }
    }
}

// --- READ ---
$feedback = $pdo->query('
    SELECT feedback_id, name, email, message, submitted_at, status
    FROM feedback
    ORDER BY submitted_at DESC, feedback_id DESC
')->fetchAll();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Gmail "compose" link. Every value is percent-encoded, so characters
// like & or ? in an address cannot add extra fields to the email.
function gmail_reply_link(string $email): string {
    return 'https://mail.google.com/mail/?' . http_build_query([
        'view' => 'cm',
        'fs'   => '1',
        'to'   => $email,
        'su'   => 'Re: Your feedback to PIS',
    ], '', '&', PHP_QUERY_RFC3986);
}

$page_title = 'Passenger Feedback';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="pis-board-heading">
    <h2>Passenger Feedback</h2>
    <a href="dashboard.php" class="btn-ghost">&larr; Dashboard</a>
</div>

<?php if ($flash): ?>
    <div class="pis-alert-list pis-section"><div class="pis-alert-item">
        <span class="pis-alert-level">Done</span>
        <p class="pis-alert-msg"><?= htmlspecialchars($flash) ?></p>
    </div></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="pis-alert-list pis-section"><div class="pis-alert-item is-critical">
        <span class="pis-alert-level">Error</span>
        <p class="pis-alert-msg"><?= htmlspecialchars($error) ?></p>
    </div></div>
<?php endif; ?>

<section class="pis-section">
    <h2 class="pis-section-title">All Feedback (<?= count($feedback) ?>)</h2>

    <?php if (!$feedback): ?>
        <div class="pis-empty-state">
            <strong>No feedback yet</strong>
            Messages that passengers send from the Contact &amp; Feedback page will appear here.
        </div>
    <?php else: ?>
        <ul class="pis-alert-list pis-feedback-list">
            <?php foreach ($feedback as $f): ?>
                <?php $id = (int)$f['feedback_id']; $status = $f['status']; ?>
                <li class="pis-alert-item pis-feedback-item is-<?= $status ?><?= $status === 'unread' ? ' is-warning' : '' ?>" id="fb-<?= $id ?>">
                    <span class="pis-alert-level"><?= $statuses[$status] ?></span>
                    <div class="pis-feedback-body">
                        <div class="pis-feedback-from">
                            <strong><?= htmlspecialchars($f['name']) ?></strong>
                            <span class="pis-feedback-email"><?= htmlspecialchars($f['email']) ?></span>
                            <span class="pis-feedback-time"><?= htmlspecialchars(date('d M Y, H:i', strtotime($f['submitted_at']))) ?></span>
                        </div>

                        <p class="pis-feedback-msg"><?= nl2br(htmlspecialchars($f['message'])) ?></p>

                        <div class="pis-feedback-actions">
                            <?php foreach ($statuses as $to => $label): ?>
                                <?php if ($to === $status) continue; // a button for each OTHER status ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="set_status">
                                    <input type="hidden" name="status" value="<?= $to ?>">
                                    <input type="hidden" name="feedback_id" value="<?= $id ?>">
                                    <button type="submit" class="btn-ghost<?= $to === 'replied' ? ' pis-btn-ok' : '' ?>">Mark as <?= $label ?></button>
                                </form>
                            <?php endforeach; ?>
                            <a href="<?= htmlspecialchars(gmail_reply_link($f['email'])) ?>" class="btn-ghost" target="_blank" rel="noopener noreferrer">
                                Reply via Gmail<span class="pis-sr-only"> (opens in a new tab)</span>
                            </a>
                            <?php if ($is_admin): ?>
                                <form method="post" onsubmit="return confirm('Delete this feedback? This cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="feedback_id" value="<?= $id ?>">
                                    <button type="submit" class="btn-ghost pis-btn-danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
