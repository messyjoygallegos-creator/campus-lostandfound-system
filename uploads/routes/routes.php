<?php
// ============================================================
// router.php — Campus Lost and Found Management System
// Place this file in the ROOT of your project folder
// Run with: php -S localhost:8000 router.php
// ============================================================

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Strip leading slash
$uri = ltrim($uri, '/');

// Remove query string if any
if (strpos($uri, '?') !== false) {
    $uri = substr($uri, 0, strpos($uri, '?'));
}

// Default route (home)
if ($uri === '' || $uri === '/') {
    require __DIR__ . '/index.php';
    exit;
}

// ============================================================
// STATIC ASSETS — serve CSS, JS, images, fonts directly
// ============================================================
$ext = pathinfo($uri, PATHINFO_EXTENSION);
$staticExtensions = ['css', 'js', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'svg', 'woff', 'woff2', 'ttf', 'map'];

if (in_array(strtolower($ext), $staticExtensions)) {
    $filePath = __DIR__ . '/' . $uri;
    if (file_exists($filePath)) {
        return false; // Let PHP built-in server handle it
    }
}

// ============================================================
// DEFINED ROUTES
// ============================================================
$routes = [

    // ----------------------------------------------------------
    // PUBLIC ROUTES (No login required)
    // ----------------------------------------------------------
    'index.php'                  => __DIR__ . '/index.php',
    'login.php'                  => __DIR__ . '/login.php',
    'register.php'               => __DIR__ . '/register.php',
    'logout.php'                 => __DIR__ . '/logout.php',

    // ----------------------------------------------------------
    // USER ROUTES (Students & Staff)
    // ----------------------------------------------------------
    'user/dashboard.php'         => __DIR__ . '/user/dashboard.php',
    'user/report_lost.php'       => __DIR__ . '/user/report_lost.php',
    'user/report_found.php'      => __DIR__ . '/user/report_found.php',
    'user/search.php'            => __DIR__ . '/user/search.php',
    'user/my_reports.php'        => __DIR__ . '/user/my_reports.php',
    'user/profile.php'           => __DIR__ . '/user/profile.php',

    // ----------------------------------------------------------
    // ADMIN / SECURITY OFFICE ROUTES
    // ----------------------------------------------------------
    'admin/dashboard.php'        => __DIR__ . '/admin/dashboard.php',
    'admin/manage_records.php'   => __DIR__ . '/admin/manage_records.php',
    'admin/verify_claim.php'     => __DIR__ . '/admin/verify_claim.php',
    'admin/reports.php'          => __DIR__ . '/admin/reports.php',

];

// ============================================================
// ROUTE MATCHING & DISPATCH
// ============================================================
if (array_key_exists($uri, $routes)) {
    $file = $routes[$uri];
    if (file_exists($file)) {
        require $file;
        exit;
    } else {
        // File is listed in routes but missing on disk
        http_response_code(500);
        echo "<h2>500 — Server Error</h2><p>Route file not found: <code>" . htmlspecialchars($file) . "</code></p>";
        exit;
    }
}

// ============================================================
// FALLBACK — Try to serve the file directly if it exists
// ============================================================
$directFile = __DIR__ . '/' . $uri;
if (file_exists($directFile) && !is_dir($directFile)) {
    require $directFile;
    exit;
}

// ============================================================
// 404 — Route not found
// ============================================================
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Page Not Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
    <div class="text-center p-5">
        <h1 class="display-1 fw-bold text-success">404</h1>
        <h4 class="mb-3">Page Not Found</h4>
        <p class="text-muted">The page <code><?= htmlspecialchars($uri) ?></code> does not exist.</p>
        <a href="/index.php" class="btn btn-success mt-2">Go to Home</a>
    </div>
</body>
</html>