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
$csrfToken = generateCSRFToken();

// Fetch current user data
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['error_msg'] = 'User not found.';
    header("Location: {$base}logout.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_msg'] = 'Invalid form submission.';
        header("Location: profile.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName   = trim($_POST['full_name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');

        if (empty($fullName)) {
            $_SESSION['error_msg'] = 'Full name is required.';
        } else {
            $update = $pdo->prepare('UPDATE users SET full_name = ?, department = ?, phone = ? WHERE id = ?');
            $update->execute([$fullName, $department ?: null, $phone ?: null, $userId]);
            $_SESSION['full_name'] = $fullName;
            $_SESSION['success_msg'] = 'Profile updated successfully!';
            header("Location: profile.php");
            exit;
        }
    } elseif ($action === 'change_password') {
        $currentPw       = $_POST['current_password'] ?? '';
        $newPw           = $_POST['new_password'] ?? '';
        $confirmNewPw    = $_POST['confirm_new_password'] ?? '';

        if (!password_verify($currentPw, $user['password'])) {
            $_SESSION['error_msg'] = 'Current password is incorrect.';
        } elseif (strlen($newPw) < 8) {
            $_SESSION['error_msg'] = 'New password must be at least 8 characters.';
        } elseif ($newPw !== $confirmNewPw) {
            $_SESSION['error_msg'] = 'New passwords do not match.';
        } else {
            $hash = password_hash($newPw, PASSWORD_BCRYPT);
            $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $update->execute([$hash, $userId]);
            $_SESSION['success_msg'] = 'Password changed successfully!';
            header("Location: profile.php");
            exit;
        }
    }
}

// Refresh user data
$stmt->execute([$userId]);
$user = $stmt->fetch();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<h3 class="mb-4" style="color: #1a5c38;">My Profile</h3>

<div class="row g-4">
    <!-- Profile Info -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header" style="background-color: #1a5c38; color: #fff;">
                <h5 class="mb-0"><i class="bi bi-person"></i> Account Information</h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        <div class="form-text">Email cannot be changed.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control" value="<?php echo ucfirst(htmlspecialchars($user['role'])); ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Student/Staff ID</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['student_id'] ?? ''); ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>

                    <button type="submit" class="btn" style="background-color: #1a5c38; color: #fff;">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Password -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header" style="background-color: #1a5c38; color: #fff;">
                <h5 class="mb-0"><i class="bi bi-key"></i> Change Password</h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required minlength="8">
                        <div class="form-text">At least 8 characters.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_new_password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn" style="background-color: #1a5c38; color: #fff;">Change Password</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm mt-4">
            <div class="card-body text-center text-muted">
                <small>Member since <?php echo date('F j, Y', strtotime($user['created_at'])); ?></small>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
