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

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to'] ?? date('Y-m-d');

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="lost_and_found_report_' . date('Ymd') . '.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Report Type', 'Item Name', 'Category', 'Date', 'Location', 'Status', 'Reporter', 'Created At']);

    $lostExport = $pdo->prepare(
        "SELECT 'Lost' AS type, li.item_name, li.category, li.date_lost AS item_date, li.location_lost, li.status, u.full_name, li.created_at
         FROM lost_items li JOIN users u ON li.user_id = u.id
         WHERE li.created_at BETWEEN ? AND ?
         ORDER BY li.created_at"
    );
    $lostExport->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
    while ($row = $lostExport->fetch()) {
        fputcsv($output, [$row['type'], $row['item_name'], $row['category'], $row['item_date'], $row['location_lost'], $row['status'], $row['full_name'], $row['created_at']]);
    }

    $foundExport = $pdo->prepare(
        "SELECT 'Found' AS type, fi.item_name, fi.category, fi.date_found AS item_date, fi.location_found, fi.status, u.full_name, fi.created_at
         FROM found_items fi JOIN users u ON fi.user_id = u.id
         WHERE fi.created_at BETWEEN ? AND ?
         ORDER BY fi.created_at"
    );
    $foundExport->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
    while ($row = $foundExport->fetch()) {
        fputcsv($output, [$row['type'], $row['item_name'], $row['category'], $row['item_date'], $row['location_found'], $row['status'], $row['full_name'], $row['created_at']]);
    }

    fclose($output);
    exit;
}

// Summary stats within date range
$stmt = $pdo->prepare("SELECT COUNT(*) FROM lost_items WHERE created_at BETWEEN ? AND ?");
$stmt->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
$totalLostRange = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM found_items WHERE created_at BETWEEN ? AND ?");
$stmt->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
$totalFoundRange = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM found_items WHERE status = 'returned' AND created_at BETWEEN ? AND ?");
$stmt->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
$returned = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM found_items WHERE status = 'disposed' AND created_at BETWEEN ? AND ?");
$stmt->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
$disposed = (int) $stmt->fetchColumn();

// Average resolution time (for approved claims)
$stmt = $pdo->prepare(
    "SELECT AVG(TIMESTAMPDIFF(HOUR, claimed_at, resolved_at)) FROM claims
     WHERE claim_status = 'approved' AND resolved_at IS NOT NULL
     AND claimed_at BETWEEN ? AND ?"
);
$stmt->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
$avgHours = $stmt->fetchColumn();
$avgResolution = $avgHours ? round($avgHours, 1) . ' hours' : 'N/A';

// Category breakdown
$catBreakdown = $pdo->prepare(
    "SELECT category, COUNT(*) AS cnt FROM (
        SELECT category FROM lost_items WHERE created_at BETWEEN ? AND ?
        UNION ALL
        SELECT category FROM found_items WHERE created_at BETWEEN ? AND ?
    ) sub GROUP BY category ORDER BY cnt DESC"
);
$catBreakdown->execute([$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59', $dateFrom . ' 00:00:00', $dateTo . ' 23:59:59']);
$categories = $catBreakdown->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h3 class="mb-4" style="color: #1a5c38;">Reports</h3>

<!-- Date filter -->
<form method="get" class="card shadow-sm p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-auto">
            <label class="form-label">From</label>
            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
        </div>
        <div class="col-auto">
            <label class="form-label">To</label>
            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn" style="background-color: #1a5c38; color: #fff;">Apply</button>
        </div>
        <div class="col-auto">
            <a href="?date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&export=csv" class="btn btn-outline-success"><i class="bi bi-download"></i> Export CSV</a>
        </div>
    </div>
</form>

<!-- Summary cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold text-primary"><?php echo $totalLostRange; ?></div>
            <div class="text-muted">Lost Reports</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold text-success"><?php echo $totalFoundRange; ?></div>
            <div class="text-muted">Found Reports</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold" style="color: #1a5c38;"><?php echo $returned; ?></div>
            <div class="text-muted">Items Returned</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold text-danger"><?php echo $disposed; ?></div>
            <div class="text-muted">Items Disposed</div>
        </div>
    </div>
</div>

<!-- Avg resolution & Category breakdown -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold" style="background-color: #1a5c38; color: #fff;">Resolution Time</div>
            <div class="card-body text-center">
                <div class="fs-1 fw-bold" style="color: #1a5c38;"><?php echo htmlspecialchars($avgResolution); ?></div>
                <p class="text-muted">Average time to resolve claims</p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header fw-bold" style="background-color: #1a5c38; color: #fff;">Category Breakdown</div>
            <div class="card-body">
                <?php if (empty($categories)): ?>
                <p class="text-muted text-center mb-0">No data for selected period.</p>
                <?php else: ?>
                <table class="table table-sm table-borderless mb-0">
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cat['category']); ?></td>
                        <td class="text-end fw-bold"><?php echo $cat['cnt']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
