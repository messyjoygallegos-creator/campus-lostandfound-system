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

$csrfToken = generateCSRFToken();

$keyword  = trim($_GET['keyword'] ?? '');
$category = $_GET['category'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to'] ?? '';
$location = trim($_GET['location'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;
$offset   = ($page - 1) * $perPage;

// Build query
$where  = ["f.status = 'unclaimed'"];
$params = [];

if ($keyword) {
    $where[] = "(f.item_name LIKE ? OR f.description LIKE ? OR f.location_found LIKE ?)";
    $likeKeyword = "%{$keyword}%";
    $params[] = $likeKeyword;
    $params[] = $likeKeyword;
    $params[] = $likeKeyword;
}
if ($category) {
    $where[] = 'f.category = ?';
    $params[] = $category;
}
if ($dateFrom) {
    $where[] = 'f.date_found >= ?';
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where[] = 'f.date_found <= ?';
    $params[] = $dateTo;
}
if ($location) {
    $where[] = 'f.location_found LIKE ?';
    $params[] = "%{$location}%";
}

$whereClause = implode(' AND ', $where);

// Count total
$countSql = "SELECT COUNT(*) FROM found_items f WHERE {$whereClause}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalItems / $perPage));

// Fetch items
$sql = "SELECT f.*, u.full_name AS reporter_name
        FROM found_items f
        JOIN users u ON f.user_id = u.id
        WHERE {$whereClause}
        ORDER BY f.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Get user's active lost items for claim dropdown
$userLost = $pdo->prepare(
    "SELECT id, item_name, tracking_number FROM lost_items WHERE user_id = ? AND status IN ('active', 'matched')"
);
$userLost->execute([$_SESSION['user_id']]);
$userLostItems = $userLost->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h3 class="mb-4" style="color: #1a5c38;">Search Found Items</h3>

<!-- Search form -->
<form method="get" class="card shadow-sm p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Keyword</label>
            <input type="text" name="keyword" class="form-control" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="Search items...">
        </div>
        <div class="col-md-2">
            <label class="form-label">Category</label>
            <select name="category" class="form-select">
                <option value="">All</option>
                <option value="Electronics" <?php echo $category === 'Electronics' ? 'selected' : ''; ?>>Electronics</option>
                <option value="Clothing" <?php echo $category === 'Clothing' ? 'selected' : ''; ?>>Clothing</option>
                <option value="Documents" <?php echo $category === 'Documents' ? 'selected' : ''; ?>>Documents</option>
                <option value="Accessories" <?php echo $category === 'Accessories' ? 'selected' : ''; ?>>Accessories</option>
                <option value="Books" <?php echo $category === 'Books' ? 'selected' : ''; ?>>Books</option>
                <option value="Keys" <?php echo $category === 'Keys' ? 'selected' : ''; ?>>Keys</option>
                <option value="Bags" <?php echo $category === 'Bags' ? 'selected' : ''; ?>>Bags</option>
                <option value="Other" <?php echo $category === 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Date From</label>
            <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Date To</label>
            <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Location</label>
            <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($location); ?>" placeholder="Location...">
        </div>
        <div class="col-md-1">
            <button type="submit" class="btn w-100" style="background-color: #1a5c38; color: #fff;"><i class="bi bi-search"></i></button>
        </div>
    </div>
</form>

<!-- Results -->
<?php if (empty($items)): ?>
<div class="alert alert-info">No found items match your criteria.</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($items as $item): ?>
    <?php
        $hasMatch = false;
        foreach ($userLostItems as $li) {
            $catStmt = $pdo->prepare('SELECT category FROM lost_items WHERE id = ?');
            $catStmt->execute([$li['id']]);
            $lostCat = $catStmt->fetchColumn();
            if ($lostCat === $item['category']) {
                $hasMatch = $li;
                break;
            }
        }
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <?php if ($item['photo']): ?>
            <<img src="/Lost_and_Found_System/uploads/items/<?php echo htmlspecialchars($item['photo']); ?>" class="card-img-top" style="height: 180px; object-fit: cover;" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
            <?php else: ?>
            <div class="card-img-top d-flex align-items-center justify-content-center bg-light" style="height: 180px;">
                <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
            </div>
            <?php endif; ?>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <h5 class="card-title"><?php echo htmlspecialchars($item['item_name']); ?></h5>
                    <?php echo statusBadge($item['status']); ?>
                </div>
                <p class="card-text small text-muted mb-1">
                    <i class="bi bi-tag"></i> <?php echo htmlspecialchars($item['category']); ?>
                </p>
                <p class="card-text small text-muted mb-1">
                    <i class="bi bi-calendar"></i> Found: <?php echo htmlspecialchars($item['date_found']); ?>
                </p>
                <p class="card-text small text-muted mb-1">
                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($item['location_found']); ?>
                </p>
                <?php if ($item['description']): ?>
                <p class="card-text small"><?php echo htmlspecialchars(substr($item['description'], 0, 100)) . (strlen($item['description']) > 100 ? '...' : ''); ?></p>
                <?php endif; ?>
                <?php if ($hasMatch): ?>
                <span class="badge bg-info mb-2">Potential match for: <?php echo htmlspecialchars($hasMatch['item_name']); ?></span>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white border-0">
                <?php if (!empty($userLostItems)): ?>
                <button type="button" class="btn btn-sm w-100" style="background-color: #1a5c38; color: #fff;" data-bs-toggle="modal" data-bs-target="#claimModal<?php echo $item['id']; ?>">
                    <i class="bi bi-hand-index"></i> Claim This Item
                </button>
                <?php else: ?>
                <button class="btn btn-sm w-100 btn-secondary" disabled>No lost items to claim against</button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Claim Modal -->
    <div class="modal fade" id="claimModal<?php echo $item['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="my_reports.php">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="submit_claim">
                    <input type="hidden" name="found_item_id" value="<?php echo $item['id']; ?>">
                    <div class="modal-header" style="background-color: #1a5c38; color: #fff;">
                        <h5 class="modal-title">Claim Item: <?php echo htmlspecialchars($item['item_name']); ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Your Lost Item Report</label>
                            <select name="lost_item_id" class="form-select" required>
                                <option value="">-- Select --</option>
                                <?php foreach ($userLostItems as $li): ?>
                                <option value="<?php echo $li['id']; ?>"><?php echo htmlspecialchars($li['item_name']); ?> (<?php echo htmlspecialchars($li['tracking_number']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Proof Description</label>
                            <textarea name="proof_description" class="form-control" rows="3" required placeholder="Describe why this item belongs to you..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn" style="background-color: #1a5c38; color: #fff;">Submit Claim</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $i; ?>&keyword=<?php echo urlencode($keyword); ?>&category=<?php echo urlencode($category); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&location=<?php echo urlencode($location); ?>">
                <?php echo $i; ?>
            </a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
