<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = require __DIR__ . '/includes/db.php';
$base = getBasePath();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="row align-items-center min-vh-75">
    <div class="col-lg-6">
        <h1 class="display-4 fw-bold" style="color: #1a5c38;">Campus Lost &amp; Found</h1>
        <p class="lead mt-3">Report lost items, search for found belongings, and reunite with your valuables. Our system connects students, staff, and security to streamline the lost and found process.</p>
        <div class="mt-4">
            <?php if (!isLoggedIn()): ?>
            <a href="<?php echo $base; ?>login.php" class="btn btn-lg px-4 me-2" style="background-color: #1a5c38; color: #fff;">Login</a>
            <a href="<?php echo $base; ?>register.php" class="btn btn-lg btn-outline-secondary px-4">Register</a>
            <?php else: ?>
            <a href="<?php echo $base; ?>user/dashboard.php" class="btn btn-lg px-4" style="background-color: #1a5c38; color: #fff;">Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6 text-center mt-4 mt-lg-0">
        <div class="p-5 rounded-4" style="background-color: #e8f5e9;">
            <i class="bi bi-shield-check" style="font-size: 6rem; color: #1a5c38;"></i>
        </div>
    </div>
</div>

<div class="row mt-5 g-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center p-4">
                <i class="bi bi-exclamation-triangle fs-1" style="color: #1a5c38;"></i>
                <h5 class="card-title mt-3">Report Lost Items</h5>
                <p class="card-text text-muted">Quickly report items you've lost on campus with detailed descriptions and photos.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center p-4">
                <i class="bi bi-hand-index-thumb fs-1" style="color: #1a5c38;"></i>
                <h5 class="card-title mt-3">Report Found Items</h5>
                <p class="card-text text-muted">Help others by reporting items you've found. Security will handle the rest.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center p-4">
                <i class="bi bi-search fs-1" style="color: #1a5c38;"></i>
                <h5 class="card-title mt-3">Search &amp; Match</h5>
                <p class="card-text text-muted">Search found items and our smart matching system will alert you of potential matches.</p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
