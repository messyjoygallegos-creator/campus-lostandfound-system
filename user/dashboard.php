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

// Summary stats
$lostCount = $pdo->prepare('SELECT COUNT(*) FROM lost_items WHERE user_id = ?');
$lostCount->execute([$userId]);
$lostTotal = (int) $lostCount->fetchColumn();

$foundCount = $pdo->prepare('SELECT COUNT(*) FROM found_items WHERE user_id = ?');
$foundCount->execute([$userId]);
$foundTotal = (int) $foundCount->fetchColumn();

$pendingClaims = $pdo->prepare(
    'SELECT COUNT(*) FROM claims WHERE claimant_id = ? AND claim_status = ?'
);
$pendingClaims->execute([$userId, 'pending']);
$pendingTotal = (int) $pendingClaims->fetchColumn();

$matchedItems = $pdo->prepare(
    'SELECT COUNT(*) FROM matches m JOIN lost_items l ON m.lost_item_id = l.id WHERE l.user_id = ? AND m.is_confirmed = 0'
);
$matchedItems->execute([$userId]);
$matchTotal = (int) $matchedItems->fetchColumn();

// Recent lost items
$recentLost = $pdo->prepare(
    'SELECT * FROM lost_items WHERE user_id = ? ORDER BY created_at DESC LIMIT 5'
);
$recentLost->execute([$userId]);

// Recent found items
$recentFound = $pdo->prepare(
    'SELECT * FROM found_items WHERE user_id = ? ORDER BY created_at DESC LIMIT 5'
);
$recentFound->execute([$userId]);
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h2 class="mb-4">User Dashboard</h2>
<p class="text-muted">Welcome, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>. Here is your activity overview.</p>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold" style="color: #1a5c38;"><?php echo $lostTotal; ?></div>
            <div class="text-muted">Lost Items Reported</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold" style="color: #1a5c38;"><?php echo $foundTotal; ?></div>
            <div class="text-muted">Found Items Reported</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold" style="color: #856404;"><?php echo $pendingTotal; ?></div>
            <div class="text-muted">Pending Claims</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card border-0 shadow-sm text-center p-3 h-100">
            <div class="fs-2 fw-bold" style="color: #0d6efd;"><?php echo $matchTotal; ?></div>
            <div class="text-muted">Potential Matches</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold" style="background-color: #1a5c38; color: #fff;">Recent Lost Reports</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Date Lost</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentLost->rowCount() === 0): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No lost items reported yet.</td></tr>
                            <?php else: ?>
                            <?php while ($item = $recentLost->fetch()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['date_lost']); ?></td>
                                <td><?php echo statusBadge($item['status']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-end">
                <a href="my_reports.php" class="btn btn-sm" style="background-color: #1a5c38; color: #fff;">View All</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold" style="background-color: #1a5c38; color: #fff;">Recent Found Reports</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Item</th>
                                <th>Date Found</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentFound->rowCount() === 0): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No found items reported yet.</td></tr>
                            <?php else: ?>
                            <?php while ($item = $recentFound->fetch()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo htmlspecialchars($item['date_found']); ?></td>
                                <td><?php echo statusBadge($item['status']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-end">
                <a href="my_reports.php" class="btn btn-sm" style="background-color: #1a5c38; color: #fff;">View All</a>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12 text-center">
        <a href="report_lost.php" class="btn me-2 mb-2" style="background-color: #1a5c38; color: #fff;"><i class="bi bi-plus-circle"></i> Report Lost Item</a>
        <a href="report_found.php" class="btn btn-secondary mb-2"><i class="bi bi-plus-circle"></i> Report Found Item</a>
        <a href="search.php" class="btn btn-outline-primary mb-2"><i class="bi bi-search"></i> Search Items</a>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
