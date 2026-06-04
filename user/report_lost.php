<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$pdo = require __DIR__ . '/../includes/db.php';
$base = getBasePath();
$pdo = require __DIR__ . '/../includes/db.php';
$base = getBasePath();

$csrfToken = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_msg'] = 'Invalid form submission.';
        header("Location: report_lost.php");
        exit;
    }

    $itemName    = trim($_POST['item_name'] ?? '');
    $category    = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $dateLost    = $_POST['date_lost'] ?? '';
    $locationLost = trim($_POST['location_lost'] ?? '');

    $errors = [];
    if (empty($itemName)) $errors[] = 'Item name is required.';
    if (empty($category)) $errors[] = 'Category is required.';
    if (empty($dateLost)) $errors[] = 'Date lost is required.';
    if (empty($locationLost)) $errors[] = 'Location lost is required.';

    if (empty($errors)) {
        $photo = uploadItemPhoto('photo');
        $trackingNumber = generateTrackingNumber($pdo);

        $stmt = $pdo->prepare(
            'INSERT INTO lost_items (user_id, item_name, category, description, date_lost, location_lost, photo, tracking_number)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'],
            $itemName,
            $category,
            $description,
            $dateLost,
            $locationLost,
            $photo,
            $trackingNumber
        ]);

        $newItemId = $pdo->lastInsertId();

        // Run auto-match
        runAutoMatch($pdo, $newItemId, 'lost');

        $_SESSION['success_msg'] = "Item reported successfully! Your tracking number is: {$trackingNumber}";
        header("Location: my_reports.php");
        exit;
    } else {
        $_SESSION['error_msg'] = implode(' ', $errors);
    }
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title mb-4" style="color: #1a5c38;">Report a Lost Item</h3>

                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Item Name <span class="text-danger">*</span></label>
                            <input type="text" name="item_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                <option value="">-- Select --</option>
                                <option>Electronics</option>
                                <option>Clothing</option>
                                <option>Documents</option>
                                <option>Accessories</option>
                                <option>Books</option>
                                <option>Keys</option>
                                <option>Bags</option>
                                <option>Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Provide details like color, brand, distinguishing features..."></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date Lost <span class="text-danger">*</span></label>
                            <input type="date" name="date_lost" class="form-control" required max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Location Lost <span class="text-danger">*</span></label>
                            <input type="text" name="location_lost" class="form-control" placeholder="e.g. Library, 2nd Floor" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Photo (optional)</label>
                        <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/gif">
                        <div class="form-text">Accepted: JPG, PNG, GIF. Max 5MB.</div>
                    </div>

                    <button type="submit" class="btn px-4" style="background-color: #1a5c38; color: #fff;">Submit Report</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
