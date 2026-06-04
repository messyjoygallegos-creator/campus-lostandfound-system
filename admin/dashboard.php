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

// Summary stats
$totalLost   = (int) $pdo->query("SELECT COUNT(*) FROM lost_items")->fetchColumn();
$totalFound  = (int) $pdo->query("SELECT COUNT(*) FROM found_items")->fetchColumn();
$pendingClaims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE claim_status = 'pending'")->fetchColumn();

$returnedThisMonth = (int) $pdo->prepare(
    "SELECT COUNT(*) FROM found_items WHERE status = 'returned' AND MONTH(updated_at) = MONTH(CURRENT_DATE) AND YEAR(updated_at) = YEAR(CURRENT_DATE)"
)->fetchColumn();

// Recent activity
$recentActivity = $pdo->query(
    "SELECT 'lost' AS type, id, item_name, created_at FROM lost_items
     UNION ALL
     SELECT 'found', id, item_name, created_at FROM found_items
     UNION ALL
     SELECT 'claim', id, 'Claim submitted', claimed_at FROM claims
     ORDER BY created_at DESC LIMIT 10"
)->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h3 class="mb-4" style="color: #1a5c38;">Guidance Office Dashboard</h3>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold text-primary"><?php echo $totalLost; ?></div>
            <div class="text-muted">Total Lost Items</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold text-success"><?php echo $totalFound; ?></div>
            <div class="text-muted">Total Found Items</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold text-warning"><?php echo $pendingClaims; ?></div>
            <div class="text-muted">Pending Claims</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold" style="color: #1a5c38;"><?php echo $returnedThisMonth; ?></div>
            <div class="text-muted">Returned This Month</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header fw-bold" style="background-color: #1a5c38; color: #fff;">Recent Activity</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Type</th><th>Details</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentActivity)): ?>
                            <tr><td colspan="3" class="text-center text-muted">No recent activity.</td></tr>
                            <?php else: ?>
                            <?php foreach ($recentActivity as $act): ?>
                            <tr>
                                <td><?php echo statusBadge($act['type'] === 'claim' ? 'pending' : $act['type']); ?></td>
                                <td><?php echo htmlspecialchars($act['item_name']); ?></td>
                                <td><?php echo htmlspecialchars($act['created_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header fw-bold" style="background-color: #1a5c38; color: #fff;">Quick Links</div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="manage_records.php" class="btn btn-outline-secondary"><i class="bi bi-table"></i> Manage Records</a>
                    <a href="verify_claim.php" class="btn btn-outline-warning"><i class="bi bi-check-circle"></i> Verify Claims <?php if ($pendingClaims > 0): ?><span class="badge bg-danger ms-1"><?php echo $pendingClaims; ?></span><?php endif; ?></a>
                    <a href="reports.php" class="btn btn-outline-info"><i class="bi bi-bar-chart"></i> Generate Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
