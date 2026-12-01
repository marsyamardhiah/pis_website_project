<?php
/**
 * Manage Trains (admin)
 * Full CRUD for the `trains` table: add, list, edit and delete trains.
 * Every query that touches user input uses a prepared statement.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_login();

$error = '';

// Values that refill the form (blank for "add", the row's values for "edit")
$form = ['train_id' => 0, 'train_no' => '', 'line_name' => '', 'origin_station_id' => 0, 'destination_station_id' => 0];

// --- CREATE / UPDATE / DELETE (all sent by POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        // Schedules for this train (and alerts on those schedules) are removed
        // with it by the ON DELETE CASCADE rules in schema.sql.
        $stmt = $pdo->prepare('DELETE FROM trains WHERE train_id = ?');
        $stmt->execute([(int)($_POST['train_id'] ?? 0)]);
        $_SESSION['flash'] = 'Train deleted.';
        header('Location: manage_trains.php');
        exit;
    }

    if ($action === 'create' || $action === 'update') {
        $form = [
            'train_id'               => (int)($_POST['train_id'] ?? 0),
            'train_no'               => strtoupper(trim($_POST['train_no'] ?? '')),
            'line_name'              => trim($_POST['line_name'] ?? ''),
            'origin_station_id'      => (int)($_POST['origin_station_id'] ?? 0),
            'destination_station_id' => (int)($_POST['destination_station_id'] ?? 0),
        ];

        if ($form['train_no'] === '' || $form['line_name'] === '' || !$form['origin_station_id'] || !$form['destination_station_id']) {
            $error = 'All fields are required.';
        } elseif (mb_strlen($form['train_no']) > 20) {
            $error = 'Train number must be 20 characters or less.';
        } elseif (mb_strlen($form['line_name']) > 100) {
            $error = 'Line name must be 100 characters or less.';
        } elseif ($form['origin_station_id'] === $form['destination_station_id']) {
            $error = 'Origin and destination must be different stations.';
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO trains (train_no, line_name, origin_station_id, destination_station_id) VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([$form['train_no'], $form['line_name'], $form['origin_station_id'], $form['destination_station_id']]);
                    $_SESSION['flash'] = 'Train added.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE trains SET train_no = ?, line_name = ?, origin_station_id = ?, destination_station_id = ? WHERE train_id = ?'
                    );
                    $stmt->execute([$form['train_no'], $form['line_name'], $form['origin_station_id'], $form['destination_station_id'], $form['train_id']]);
                    $_SESSION['flash'] = 'Train updated.';
                }
                header('Location: manage_trains.php');
                exit;
            } catch (PDOException $e) {
                // MySQL error 1062 = duplicate value in a UNIQUE column (train_no)
                if (($e->errorInfo[1] ?? 0) == 1062) {
                    $error = 'Train number "' . $form['train_no'] . '" is already used by another train.';
                } else {
                    $error = 'Could not save the train.';
                }
            }
        }
    }
}

// --- Load a row into the form when "Edit" was clicked ---
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT train_id, train_no, line_name, origin_station_id, destination_station_id FROM trains WHERE train_id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
    }
}
$editing = $form['train_id'] > 0;

// --- READ (list, with how many schedule stops each train has) ---
$trains = $pdo->query("
    SELECT t.train_id, t.train_no, t.line_name,
           so.station_name AS origin_name, sd.station_name AS destination_name,
           (SELECT COUNT(*) FROM schedules sc WHERE sc.train_id = t.train_id) AS stop_count
    FROM trains t
    JOIN stations so ON so.station_id = t.origin_station_id
    JOIN stations sd ON sd.station_id = t.destination_station_id
    ORDER BY t.train_no
")->fetchAll();

$stations = $pdo->query('SELECT station_id, station_name FROM stations ORDER BY station_name')->fetchAll();

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$page_title = 'Manage Trains';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="pis-board-heading">
    <h2>Manage Trains</h2>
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
    <div class="pis-search-panel">
        <div class="pis-search-panel-head"><?= $editing ? 'EDIT TRAIN #' . (int)$form['train_id'] : 'ADD NEW TRAIN' ?></div>
        <form method="post" class="pis-search-form">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
            <input type="hidden" name="train_id" value="<?= (int)$form['train_id'] ?>">

            <div class="pis-field">
                <label for="train_no">Train No.</label>
                <input type="text" id="train_no" name="train_no" class="pis-input" maxlength="20" required
                       placeholder="e.g. ETS-307" style="text-transform: uppercase;"
                       value="<?= htmlspecialchars($form['train_no']) ?>">
            </div>

            <div class="pis-field" style="flex-grow: 2;">
                <label for="line_name">Line Name</label>
                <input type="text" id="line_name" name="line_name" class="pis-input" maxlength="100" required
                       placeholder="e.g. ETS Gold" value="<?= htmlspecialchars($form['line_name']) ?>">
            </div>

            <div class="pis-field">
                <label for="origin_station_id">Origin</label>
                <select id="origin_station_id" name="origin_station_id" class="pis-select" required>
                    <option value="">Select origin</option>
                    <?php foreach ($stations as $s): ?>
                        <option value="<?= (int)$s['station_id'] ?>" <?= (int)$s['station_id'] === (int)$form['origin_station_id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['station_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pis-field">
                <label for="destination_station_id">Destination</label>
                <select id="destination_station_id" name="destination_station_id" class="pis-select" required>
                    <option value="">Select destination</option>
                    <?php foreach ($stations as $s): ?>
                        <option value="<?= (int)$s['station_id'] ?>" <?= (int)$s['station_id'] === (int)$form['destination_station_id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['station_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn-signal"><?= $editing ? 'Save Changes' : 'Add Train' ?></button>
            <?php if ($editing): ?>
                <a href="manage_trains.php" class="btn-ghost">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<section class="pis-section">
    <h2 class="pis-section-title">All Trains (<?= count($trains) ?>)</h2>

    <?php if (!$trains): ?>
        <div class="pis-empty-state">
            <strong>No trains yet</strong>
            Use the form above to add the first train.
        </div>
    <?php else: ?>
        <div class="departure-board">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Train No.</th>
                        <th>Line</th>
                        <th>Origin</th>
                        <th>Destination</th>
                        <th>Stops</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($trains as $t): ?>
                    <tr>
                        <td><?= (int)$t['train_id'] ?></td>
                        <td><?= htmlspecialchars($t['train_no']) ?></td>
                        <td style="color:#fff; font-family:var(--font-body); font-weight:600;"><?= htmlspecialchars($t['line_name']) ?></td>
                        <td><?= htmlspecialchars($t['origin_name']) ?></td>
                        <td><?= htmlspecialchars($t['destination_name']) ?></td>
                        <td><?= (int)$t['stop_count'] ?></td>
                        <td style="white-space:nowrap;">
                            <a href="manage_trains.php?edit=<?= (int)$t['train_id'] ?>" class="btn-ghost" style="padding:0.25rem 0.7rem;">Edit</a>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this train? Its schedule stops and any alerts on them will also be removed.');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="train_id" value="<?= (int)$t['train_id'] ?>">
                                <button type="submit" class="btn-ghost" style="padding:0.25rem 0.7rem; color:var(--pis-red); border-color:var(--pis-red); cursor:pointer;">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
