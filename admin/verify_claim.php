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

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_msg'] = 'Invalid form submission.';
        header("Location: verify_claim.php");
        exit;
    }

    $claimId     = (int)($_POST['claim_id'] ?? 0);
    $action      = $_POST['claim_action'] ?? '';
    $adminNotes  = trim($_POST['admin_notes'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM claims WHERE id = ?');
    $stmt->execute([$claimId]);
    $claim = $stmt->fetch();

    if (!$claim) {
        $_SESSION['error_msg'] = 'Claim not found.';
        header("Location: verify_claim.php");
        exit;
    }

    if ($action === 'approve') {
        $pdo->beginTransaction();
        try {
            // Update claim
            $pdo->prepare("UPDATE claims SET claim_status = 'approved', verified_by = ?, admin_notes = ?, resolved_at = NOW() WHERE id = ?")
                ->execute([$_SESSION['user_id'], $adminNotes ?: null, $claimId]);

            // Update lost item
            $pdo->prepare("UPDATE lost_items SET status = 'claimed' WHERE id = ?")
                ->execute([$claim['lost_item_id']]);

            // Update found item
            $pdo->prepare("UPDATE found_items SET status = 'returned' WHERE id = ?")
                ->execute([$claim['found_item_id']]);

            $pdo->commit();

            // Notify claimant
            $lostStmt = $pdo->prepare('SELECT item_name FROM lost_items WHERE id = ?');
            $lostStmt->execute([$claim['lost_item_id']]);
            $itemName = $lostStmt->fetchColumn();
            sendNotification($pdo, $claim['claimant_id'], "Your claim for '{$itemName}' has been approved! Please visit the Guidance Office to collect your item.", 'claim_approved', $claim['lost_item_id']);

            $_SESSION['success_msg'] = 'Claim approved successfully.';
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error_msg'] = 'Error processing approval: ' . $e->getMessage();
        }

    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE claims SET claim_status = 'rejected', verified_by = ?, admin_notes = ?, resolved_at = NOW() WHERE id = ?")
            ->execute([$_SESSION['user_id'], $adminNotes ?: null, $claimId]);

        $lostStmt = $pdo->prepare('SELECT item_name FROM lost_items WHERE id = ?');
        $lostStmt->execute([$claim['lost_item_id']]);
        $itemName = $lostStmt->fetchColumn();
        $reason = $adminNotes ? " Reason: {$adminNotes}" : '';
        sendNotification($pdo, $claim['claimant_id'], "Your claim for '{$itemName}' has been rejected.{$reason}", 'claim_rejected', $claim['lost_item_id']);

        $_SESSION['success_msg'] = 'Claim rejected.';
    }

    header("Location: verify_claim.php");
    exit;
}

// Fetch all pending claims
$pendingStmt = $pdo->query(
    "SELECT c.*, li.item_name AS lost_item_name, li.tracking_number, li.description AS lost_description,
            fi.item_name AS found_item_name, fi.description AS found_description,
            u.full_name AS claimant_name, u.email AS claimant_email, u.phone AS claimant_phone
     FROM claims c
     JOIN lost_items li ON c.lost_item_id = li.id
     JOIN found_items fi ON c.found_item_id = fi.id
     JOIN users u ON c.claimant_id = u.id
     ORDER BY c.claimed_at DESC"
);
$allClaims = $pendingStmt->fetchAll();

$pendingClaims = array_filter($allClaims, fn($c) => $c['claim_status'] === 'pending');
$resolvedClaims = array_filter($allClaims, fn($c) => $c['claim_status'] !== 'pending');
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h3 class="mb-4" style="color: #1a5c38;">Verify Claims</h3>

<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pendingClaims" type="button">Pending <?php if (count($pendingClaims) > 0): ?><span class="badge bg-danger ms-1"><?php echo count($pendingClaims); ?></span><?php endif; ?></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#resolvedClaims" type="button">Resolved</button></li>
</ul>

<div class="tab-content">
    <!-- Pending -->
    <div class="tab-pane fade show active" id="pendingClaims">
        <?php if (empty($pendingClaims)): ?>
        <div class="alert alert-success">No pending claims to review.</div>
        <?php else: ?>
        <?php foreach ($pendingClaims as $claim): ?>
        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Claim #<?php echo $claim['id']; ?> — <?php echo htmlspecialchars($claim['claimant_name']); ?></strong>
                <span class="badge bg-warning text-dark">Pending</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Lost Item</h6>
                        <p class="mb-1"><strong><?php echo htmlspecialchars($claim['lost_item_name']); ?></strong> (<?php echo htmlspecialchars($claim['tracking_number']); ?>)</p>
                        <p class="small text-muted"><?php echo htmlspecialchars(substr($claim['lost_description'] ?? '', 0, 200)); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6>Found Item</h6>
                        <p class="mb-1"><strong><?php echo htmlspecialchars($claim['found_item_name']); ?></strong></p>
                        <p class="small text-muted"><?php echo htmlspecialchars(substr($claim['found_description'] ?? '', 0, 200)); ?></p>
                    </div>
                </div>
                <div class="mt-2">
                    <h6>Claimant Proof</h6>
                    <p class="mb-1"><?php echo nl2br(htmlspecialchars($claim['proof_description'] ?? '')); ?></p>
                    <p class="small text-muted mb-0">Contact: <?php echo htmlspecialchars($claim['claimant_email']); ?> | <?php echo htmlspecialchars($claim['claimant_phone'] ?? 'N/A'); ?></p>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#approveModal<?php echo $claim['id']; ?>"><i class="bi bi-check-lg"></i> Approve</button>
                    <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $claim['id']; ?>"><i class="bi bi-x-lg"></i> Reject</button>
                    <small class="text-muted ms-2 align-self-center">Claimed: <?php echo htmlspecialchars($claim['claimed_at']); ?></small>
                </div>
            </div>
        </div>

        <!-- Approve Modal -->
        <div class="modal fade" id="approveModal<?php echo $claim['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="claim_id" value="<?php echo $claim['id']; ?>">
                        <input type="hidden" name="claim_action" value="approve">
                        <div class="modal-header" style="background-color: #1a5c38; color: #fff;">
                            <h5 class="modal-title">Approve Claim</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>Approve claim for <strong><?php echo htmlspecialchars($claim['claimant_name']); ?></strong> regarding <strong><?php echo htmlspecialchars($claim['lost_item_name']); ?></strong>?</p>
                            <div class="mb-3">
                                <label class="form-label">Admin Notes (optional)</label>
                                <textarea name="admin_notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Approve</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Reject Modal -->
        <div class="modal fade" id="rejectModal<?php echo $claim['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        <input type="hidden" name="claim_id" value="<?php echo $claim['id']; ?>">
                        <input type="hidden" name="claim_action" value="reject">
                        <div class="modal-header" style="background-color: #dc3545; color: #fff;">
                            <h5 class="modal-title">Reject Claim</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>Reject claim for <strong><?php echo htmlspecialchars($claim['claimant_name']); ?></strong> regarding <strong><?php echo htmlspecialchars($claim['lost_item_name']); ?></strong>?</p>
                            <div class="mb-3">
                                <label class="form-label">Reason for Rejection <span class="text-danger">*</span></label>
                                <textarea name="admin_notes" class="form-control" rows="3" required placeholder="Explain why the claim was rejected..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Reject</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Resolved -->
    <div class="tab-pane fade" id="resolvedClaims">
        <?php if (empty($resolvedClaims)): ?>
        <div class="alert alert-info">No resolved claims.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Claimant</th>
                        <th>Lost Item</th>
                        <th>Found Item</th>
                        <th>Status</th>
                        <th>Resolved At</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resolvedClaims as $claim): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($claim['claimant_name']); ?></td>
                        <td><?php echo htmlspecialchars($claim['lost_item_name']); ?></td>
                        <td><?php echo htmlspecialchars($claim['found_item_name']); ?></td>
                        <td><?php echo statusBadge($claim['claim_status']); ?></td>
                        <td><?php echo htmlspecialchars($claim['resolved_at'] ?? '--'); ?></td>
                        <td><?php echo htmlspecialchars($claim['admin_notes'] ?? '--'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
