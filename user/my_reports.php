<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php'; // ← ADD THIS LINE
requireLogin();
$pdo = require __DIR__ . '/../includes/db.php';
$base = getBasePath();
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
$pdo = require __DIR__ . '/../includes/db.php';
$base = getBasePath();

$userId = $_SESSION['user_id'];

// Handle claim submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_claim') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_msg'] = 'Invalid form submission.';
        header("Location: search.php");
        exit;
    }

    $lostItemId  = (int)($_POST['lost_item_id'] ?? 0);
    $foundItemId = (int)($_POST['found_item_id'] ?? 0);
    $proof       = trim($_POST['proof_description'] ?? '');

    if ($lostItemId && $foundItemId && $proof) {
        // Verify ownership of lost item
        $check = $pdo->prepare('SELECT id FROM lost_items WHERE id = ? AND user_id = ?');
        $check->execute([$lostItemId, $userId]);
        if ($check->fetch()) {
            // Check if claim already exists
            $dup = $pdo->prepare('SELECT id FROM claims WHERE lost_item_id = ? AND found_item_id = ?');
            $dup->execute([$lostItemId, $foundItemId]);
            if (!$dup->fetch()) {
                $stmt = $pdo->prepare(
                    'INSERT INTO claims (lost_item_id, found_item_id, claimant_id, proof_description) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$lostItemId, $foundItemId, $userId, $proof]);

                // Notify security office
                $secStmt = $pdo->query("SELECT id FROM users WHERE role = 'security' AND is_active = 1");
                while ($sec = $secStmt->fetch()) {
                    sendNotification($pdo, $sec['id'], 'A new claim has been submitted and requires verification.', 'claim_submitted', $lostItemId);
                }

                // Notify claimant
                sendNotification($pdo, $userId, 'Your claim has been submitted and is pending verification by Security.', 'claim_submitted', $lostItemId);

                $_SESSION['success_msg'] = 'Claim submitted successfully! Awaiting security verification.';
            } else {
                $_SESSION['error_msg'] = 'You have already submitted a claim for this pair.';
            }
        } else {
            $_SESSION['error_msg'] = 'Invalid lost item selection.';
        }
    } else {
        $_SESSION['error_msg'] = 'Please select a lost item and provide a proof description.';
    }
    header("Location: my_reports.php");
    exit;
}

// Handle mark notification as read
if (isset($_GET['read_notification'])) {
    $notifId = (int)$_GET['read_notification'];
    markNotificationRead($pdo, $notifId, $userId);
    if (isset($_GET['redirect_to'])) {
        header("Location: " . urldecode($_GET['redirect_to']));
    } else {
        header("Location: my_reports.php");
    }
    exit;
}

// Pagination for lost items
$lostPage = max(1, (int)($_GET['lost_page'] ?? 1));
$perPage = 10;
$lostOffset = ($lostPage - 1) * $perPage;

$lostCount = $pdo->prepare('SELECT COUNT(*) FROM lost_items WHERE user_id = ?');
$lostCount->execute([$userId]);
$lostTotal = (int) $lostCount->fetchColumn();
$lostPages = max(1, ceil($lostTotal / $perPage));

$lostStmt = $pdo->prepare(
    'SELECT * FROM lost_items WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?'
);
$lostStmt->execute([$userId, $perPage, $lostOffset]);
$lostItems = $lostStmt->fetchAll();

// Pagination for found items
$foundPage = max(1, (int)($_GET['found_page'] ?? 1));
$foundOffset = ($foundPage - 1) * $perPage;

$foundCount = $pdo->prepare('SELECT COUNT(*) FROM found_items WHERE user_id = ?');
$foundCount->execute([$userId]);
$foundTotal = (int) $foundCount->fetchColumn();
$foundPages = max(1, ceil($foundTotal / $perPage));

$foundStmt = $pdo->prepare(
    'SELECT * FROM found_items WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?'
);
$foundStmt->execute([$userId, $perPage, $foundOffset]);
$foundItems = $foundStmt->fetchAll();

// Claims
$claimsStmt = $pdo->prepare(
    'SELECT c.*, li.item_name AS lost_item_name, fi.item_name AS found_item_name
     FROM claims c
     JOIN lost_items li ON c.lost_item_id = li.id
     JOIN found_items fi ON c.found_item_id = fi.id
     WHERE c.claimant_id = ?
     ORDER BY c.claimed_at DESC'
);
$claimsStmt->execute([$userId]);
$claims = $claimsStmt->fetchAll();

// Notifications
$notifStmt = $pdo->prepare(
    'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50'
);
$notifStmt->execute([$userId]);
$notifications = $notifStmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h3 class="mb-4" style="color: #1a5c38;">My Reports &amp; Notifications</h3>

<ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="lost-tab" data-bs-toggle="tab" data-bs-target="#lost" type="button">Lost Items</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="found-tab" data-bs-toggle="tab" data-bs-target="#found" type="button">Found Items</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="claims-tab" data-bs-toggle="tab" data-bs-target="#claims" type="button">Claims</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link position-relative" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications" type="button">
            Notifications
            <?php
            $unreadNotif = array_filter($notifications, fn($n) => !$n['is_read']);
            if (count($unreadNotif) > 0):
            ?>
            <span class="badge bg-danger ms-1"><?php echo count($unreadNotif); ?></span>
            <?php endif; ?>
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- Lost Items Tab -->
    <div class="tab-pane fade show active" id="lost">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Tracking #</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Date Lost</th>
                        <th>Location</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lostItems)): ?>
                    <tr><td colspan="6" class="text-center text-muted">No lost items reported.</td></tr>
                    <?php else: ?>
                    <?php foreach ($lostItems as $item): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($item['tracking_number']); ?></code></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo htmlspecialchars($item['date_lost']); ?></td>
                        <td><?php echo htmlspecialchars($item['location_lost']); ?></td>
                        <td><?php echo statusBadge($item['status']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($lostPages > 1): ?>
        <nav><ul class="pagination pagination-sm justify-content-center">
            <?php for ($i = 1; $i <= $lostPages; $i++): ?>
            <li class="page-item <?php echo $i === $lostPage ? 'active' : ''; ?>">
                <a class="page-link" href="?lost_page=<?php echo $i; ?>#lost"><?php echo $i; ?></a>
            </li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </div>

    <!-- Found Items Tab -->
    <div class="tab-pane fade" id="found">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Date Found</th>
                        <th>Location</th>
                        <th>Holding Location</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($foundItems)): ?>
                    <tr><td colspan="6" class="text-center text-muted">No found items reported.</td></tr>
                    <?php else: ?>
                    <?php foreach ($foundItems as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo htmlspecialchars($item['date_found']); ?></td>
                        <td><?php echo htmlspecialchars($item['location_found']); ?></td>
                        <td><?php echo htmlspecialchars($item['holding_location']); ?></td>
                        <td><?php echo statusBadge($item['status']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($foundPages > 1): ?>
        <nav><ul class="pagination pagination-sm justify-content-center">
            <?php for ($i = 1; $i <= $foundPages; $i++): ?>
            <li class="page-item <?php echo $i === $foundPage ? 'active' : ''; ?>">
                <a class="page-link" href="?found_page=<?php echo $i; ?>#found"><?php echo $i; ?></a>
            </li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </div>

    <!-- Claims Tab -->
    <div class="tab-pane fade" id="claims">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Lost Item</th>
                        <th>Found Item</th>
                        <th>Status</th>
                        <th>Claimed At</th>
                        <th>Admin Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($claims)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No claims submitted.</td></tr>
                    <?php else: ?>
                    <?php foreach ($claims as $c): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['lost_item_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['found_item_name']); ?></td>
                        <td><?php echo statusBadge($c['claim_status']); ?></td>
                        <td><?php echo htmlspecialchars($c['claimed_at']); ?></td>
                        <td><?php echo htmlspecialchars($c['admin_notes'] ?? '--'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Notifications Tab -->
    <div class="tab-pane fade" id="notifications">
        <?php if (empty($notifications)): ?>
        <div class="alert alert-info">No notifications yet.</div>
        <?php else: ?>
        <div class="list-group">
            <?php foreach ($notifications as $notif): ?>
            <a href="?read_notification=<?php echo $notif['id']; ?>&redirect_to=<?php echo urlencode('my_reports.php'); ?>" class="list-group-item list-group-item-action <?php echo $notif['is_read'] ? '' : 'fw-bold'; ?>">
                <div class="d-flex w-100 justify-content-between">
                    <small class="text-muted"><?php echo htmlspecialchars($notif['type']); ?></small>
                    <small class="text-muted"><?php echo htmlspecialchars($notif['created_at']); ?></small>
                </div>
                <p class="mb-1"><?php echo htmlspecialchars($notif['message']); ?></p>
                <?php if (!$notif['is_read']): ?>
                <span class="badge bg-primary">New</span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
