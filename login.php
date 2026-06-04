<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = require __DIR__ . '/includes/db.php';
$base = getBasePath();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_msg'] = 'Invalid form submission.';
        header("Location: {$base}login.php");
        exit;
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $_SESSION['error_msg'] = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];

            $_SESSION['success_msg'] = 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!';

            if ($user['role'] === 'security') {
                header("Location: {$base}admin/dashboard.php");
            } else {
                header("Location: {$base}user/dashboard.php");
            }
            exit;
        } else {
            $_SESSION['error_msg'] = 'Invalid email or password.';
        }
    }

    header("Location: {$base}login.php");
    exit;
}

$csrfToken = generateCSRFToken();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title text-center mb-4" style="color: #1a5c38;">Login</h3>

                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn w-100" style="background-color: #1a5c38; color: #fff;">Login</button>
                </form>

                <p class="text-center mt-3 mb-0">
                    Don't have an account? <a href="<?php echo $base; ?>register.php">Register here</a>.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
