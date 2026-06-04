<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo getBasePath(); ?>assets/css/style.css">
</head>
<body>
<?php
require_once __DIR__ . '/functions.php';
if (isLoggedIn()):
    $isSecurity = ($_SESSION['role'] === 'security');
    $unreadCount = 0;
    if (isset($pdo)) {
        $unreadCount = getUnreadNotificationCount($pdo, $_SESSION['user_id']);
    }
?>
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #1a5c38;">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?php echo getBasePath(); ?>index.php">
            <i class="bi bi-shield-check"></i> Lost &amp; Found
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto">
            <?php if ($isSecurity): ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>admin/manage_records.php"><i class="bi bi-table"></i> Manage Records</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>admin/verify_claim.php"><i class="bi bi-check-circle"></i> Verify Claims</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>admin/reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
            <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>user/dashboard.php"><i class="bi bi-house"></i> Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>user/report_lost.php"><i class="bi bi-exclamation-triangle"></i> Report Lost</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>user/report_found.php"><i class="bi bi-hand-index-thumb"></i> Report Found</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>user/search.php"><i class="bi bi-search"></i> Search Items</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo getBasePath(); ?>user/my_reports.php"><i class="bi bi-file-text"></i> My Reports</a></li>
            <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link position-relative" href="<?php echo getBasePath(); ?>user/my_reports.php">
                        <i class="bi bi-bell"></i>
                        <?php if ($unreadCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $unreadCount; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?php echo getBasePath(); ?>user/profile.php"><i class="bi bi-gear"></i> Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo getBasePath(); ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>
<div class="container mt-4">
<?php echo displayMessage(); ?>
