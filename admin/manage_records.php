<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php'; // ← ADD THIS LINE
requireLogin();
$pdo = require __DIR__ . '/../includes/db.php';
$base = getBasePath();
require_once __DIR__ . '/../includes/auth.php';
requireRole('security');
$pdo = require __DIR__ . '/../includes/db.php';
$base = getBasePath();

$csrfToken = generateCSRFToken();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_msg'] = 'Invalid form submission.';
        header("Location: manage_records.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $recordType = $_POST['record_type'] ?? '';
        $recordId   = (int)($_POST['record_id'] ?? 0);
        $newStatus  = $_POST['status'] ?? '';

        if ($recordType === 'lost' && in_array($newStatus, ['active', 'matched', 'claimed', 'closed'])) {
            $pdo->prepare('UPDATE lost_items SET status = ? WHERE id = ?')->execute([$newStatus, $recordId]);
            $_SESSION['success_msg'] = 'Lost item status updated.';
        } elseif ($recordType === 'found' && in_array($newStatus, ['unclaimed', 'matched', 'returned', 'disposed'])) {
            $pdo->prepare('UPDATE found_items SET status = ? WHERE id = ?')->execute([$newStatus, $recordId]);
            $_SESSION['success_msg'] = 'Found item status updated.';
        } else {
            $_SESSION['error_msg'] = 'Invalid status update.';
        }
        header("Location: manage_records.php");
        exit;
    }

    if ($action === 'delete_record') {
        $recordType = $_POST['record_type'] ?? '';
        $recordId   = (int)($_POST['record_id'] ?? 0);

        if ($recordType === 'lost') {
            $pdo->prepare('DELETE FROM lost_items WHERE id = ?')->execute([$recordId]);
        } elseif ($recordType === 'found') {
            $pdo->prepare('DELETE FROM found_items WHERE id = ?')->execute([$recordId]);
        }
        $_SESSION['success_msg'] = 'Record deleted.';
        header("Location: manage_records.php");
        exit;
    }

    if ($action === 'bulk_dispose') {
        $ids = $_POST['record_ids'] ?? [];
        $recordType = $_POST['record_type'] ?? '';
        if (!empty($ids) && $recordType === 'found') {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("UPDATE found_items SET status = 'disposed' WHERE id IN ($placeholders) AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)")->execute($ids);
            $_SESSION['success_msg'] = 'Selected items disposed.';
        } elseif (!empty($ids) && $recordType === 'lost') {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $pdo->prepare("UPDATE lost_items SET status = 'closed' WHERE id IN ($placeholders)")->execute($ids);
            $_SESSION['success_msg'] = 'Selected items closed.';
        }
        header("Location: manage_records.php");
        exit;
    }
}

// Filters
$lostStatusFilter   = $_GET['lost_status'] ?? '';
$foundStatusFilter  = $_GET['found_status'] ?? '';
$lostCatFilter      = $_GET['lost_category'] ?? '';
$foundCatFilter     = $_GET['found_category'] ?? '';

// Fetch lost items
$lostWhere = [];
$lostParams = [];
if ($lostStatusFilter) {
    $lostWhere[] = 'status = ?';
    $lostParams[] = $lostStatusFilter;
}
if ($lostCatFilter) {
    $lostWhere[] = 'category = ?';
    $lostParams[] = $lostCatFilter;
}
$lostWhereClause = $lostWhere ? 'WHERE ' . implode(' AND ', $lostWhere) : '';
$lostItems = $pdo->prepare(
    "SELECT li.*, u.full_name AS reporter FROM lost_items li JOIN users u ON li.user_id = u.id {$lostWhereClause} ORDER BY li.created_at DESC"
);
$lostItems->execute($lostParams);

// Fetch found items
$foundWhere = [];
$foundParams = [];
if ($foundStatusFilter) {
    $foundWhere[] = 'status = ?';
    $foundParams[] = $foundStatusFilter;
}
if ($foundCatFilter) {
    $foundWhere[] = 'category = ?';
    $foundParams[] = $foundCatFilter;
}
$foundWhereClause = $foundWhere ? 'WHERE ' . implode(' AND ', $foundWhere) : '';
$foundItems = $pdo->prepare(
    "SELECT fi.*, u.full_name AS reporter FROM found_items fi JOIN users u ON fi.user_id = u.id {$foundWhereClause} ORDER BY fi.created_at DESC"
);
$foundItems->execute($foundParams);
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h3 class="mb-4" style="color: #1a5c38;">Manage Records</h3>

<ul class="nav nav-tabs mb-4" id="recordsTab" role="tablist">
    <li class="nav-item"><button class="nav-link active" id="lost-tab" data-bs-toggle="tab" data-bs-target="#lostRecords" type="button">Lost Items</button></li>
    <li class="nav-item"><button class="nav-link" id="found-tab" data-bs-toggle="tab" data-bs-target="#foundRecords" type="button">Found Items</button></li>
</ul>

<div class="tab-content">
    <!-- Lost Items -->
    <div class="tab-pane fade show active" id="lostRecords">
        <form method="get" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="lost">
            <div class="col-auto">
                <select name="lost_status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $lostStatusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="matched" <?php echo $lostStatusFilter === 'matched' ? 'selected' : ''; ?>>Matched</option>
                    <option value="claimed" <?php echo $lostStatusFilter === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                    <option value="closed" <?php echo $lostStatusFilter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>
            <div class="col-auto">
                <select name="lost_category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <option>Electronics</option><option>Clothing</option><option>Documents</option>
                    <option>Accessories</option><option>Books</option><option>Keys</option><option>Bags</option><option>Other</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm" style="background-color: #1a5c38; color: #fff;">Filter</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th><input type="checkbox" id="selectAllLost"></th>
                        <th>Tracking #</th>
                        <th>Item</th>
                        <th>Reporter</th>
                        <th>Category</th>
                        <th>Date Lost</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($lostItems->rowCount() === 0): ?>
                    <tr><td colspan="9" class="text-center text-muted">No records found.</td></tr>
                    <?php else: ?>
                    <?php while ($item = $lostItems->fetch()): ?>
                    <tr>
                        <td><input type="checkbox" name="record_ids[]" value="<?php echo $item['id']; ?>" form="bulkLostForm" class="lostCheckbox"></td>
                        <td><code><?php echo htmlspecialchars($item['tracking_number']); ?></code></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['reporter']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo htmlspecialchars($item['date_lost']); ?></td>
                        <td><?php echo htmlspecialchars($item['location_lost']); ?></td>
                        <td><?php echo statusBadge($item['status']); ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <form method="post" class="d-inline" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="record_type" value="lost">
                                    <input type="hidden" name="record_id" value="<?php echo $item['id']; ?>">
                                    <select name="status" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()">
                                        <option value="active" <?php echo $item['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="matched" <?php echo $item['status'] === 'matched' ? 'selected' : ''; ?>>Matched</option>
                                        <option value="claimed" <?php echo $item['status'] === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                                        <option value="closed" <?php echo $item['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                </form>
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModalLost<?php echo $item['id']; ?>"><i class="bi bi-trash"></i></button>
                            </div>
                            <!-- Delete Modal -->
                            <div class="modal fade" id="deleteModalLost<?php echo $item['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header"><h6 class="modal-title">Confirm Delete</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">Delete "<?php echo htmlspecialchars($item['item_name']); ?>"?</div>
                                        <div class="modal-footer">
                                            <form method="post">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="delete_record">
                                                <input type="hidden" name="record_type" value="lost">
                                                <input type="hidden" name="record_id" value="<?php echo $item['id']; ?>">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <form method="post" id="bulkLostForm" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="bulk_dispose">
            <input type="hidden" name="record_type" value="lost">
            <button type="submit" class="btn btn-sm btn-danger">Close Selected</button>
        </form>
    </div>

    <!-- Found Items -->
    <div class="tab-pane fade" id="foundRecords">
        <form method="get" class="row g-2 mb-3">
            <input type="hidden" name="tab" value="found">
            <div class="col-auto">
                <select name="found_status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="unclaimed" <?php echo $foundStatusFilter === 'unclaimed' ? 'selected' : ''; ?>>Unclaimed</option>
                    <option value="matched" <?php echo $foundStatusFilter === 'matched' ? 'selected' : ''; ?>>Matched</option>
                    <option value="returned" <?php echo $foundStatusFilter === 'returned' ? 'selected' : ''; ?>>Returned</option>
                    <option value="disposed" <?php echo $foundStatusFilter === 'disposed' ? 'selected' : ''; ?>>Disposed</option>
                </select>
            </div>
            <div class="col-auto">
                <select name="found_category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <option>Electronics</option><option>Clothing</option><option>Documents</option>
                    <option>Accessories</option><option>Books</option><option>Keys</option><option>Bags</option><option>Other</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm" style="background-color: #1a5c38; color: #fff;">Filter</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th><input type="checkbox" id="selectAllFound"></th>
                        <th>Item</th>
                        <th>Reporter</th>
                        <th>Category</th>
                        <th>Date Found</th>
                        <th>Location</th>
                        <th>Holding</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($foundItems->rowCount() === 0): ?>
                    <tr><td colspan="9" class="text-center text-muted">No records found.</td></tr>
                    <?php else: ?>
                    <?php while ($item = $foundItems->fetch()): ?>
                    <tr>
                        <td><input type="checkbox" name="record_ids[]" value="<?php echo $item['id']; ?>" form="bulkFoundForm" class="foundCheckbox"></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['reporter']); ?></td>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo htmlspecialchars($item['date_found']); ?></td>
                        <td><?php echo htmlspecialchars($item['location_found']); ?></td>
                        <td><?php echo htmlspecialchars($item['holding_location']); ?></td>
                        <td><?php echo statusBadge($item['status']); ?></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="record_type" value="found">
                                    <input type="hidden" name="record_id" value="<?php echo $item['id']; ?>">
                                    <select name="status" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()">
                                        <option value="unclaimed" <?php echo $item['status'] === 'unclaimed' ? 'selected' : ''; ?>>Unclaimed</option>
                                        <option value="matched" <?php echo $item['status'] === 'matched' ? 'selected' : ''; ?>>Matched</option>
                                        <option value="returned" <?php echo $item['status'] === 'returned' ? 'selected' : ''; ?>>Returned</option>
                                        <option value="disposed" <?php echo $item['status'] === 'disposed' ? 'selected' : ''; ?>>Disposed</option>
                                    </select>
                                </form>
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModalFound<?php echo $item['id']; ?>"><i class="bi bi-trash"></i></button>
                            </div>
                            <div class="modal fade" id="deleteModalFound<?php echo $item['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-sm">
                                    <div class="modal-content">
                                        <div class="modal-header"><h6 class="modal-title">Confirm Delete</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">Delete "<?php echo htmlspecialchars($item['item_name']); ?>"?</div>
                                        <div class="modal-footer">
                                            <form method="post">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                <input type="hidden" name="action" value="delete_record">
                                                <input type="hidden" name="record_type" value="found">
                                                <input type="hidden" name="record_id" value="<?php echo $item['id']; ?>">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <form method="post" id="bulkFoundForm" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="bulk_dispose">
            <input type="hidden" name="record_type" value="found">
            <button type="submit" class="btn btn-sm btn-danger">Dispose Selected (30+ days)</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
