<?php
/**
 * Helper functions for notifications, matching, file uploads, and display.
 */

/**
 * Send a notification to a user.
 */
function sendNotification($pdo, $user_id, $message, $type, $related_id = null)
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, message, type, related_id) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$user_id, $message, $type, $related_id]);
}

/**
 * Get the count of unread notifications for a user.
 */
function getUnreadNotificationCount($pdo, $user_id)
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$user_id]);
    return (int) $stmt->fetchColumn();
}

/**
 * Mark a notification as read.
 */
function markNotificationRead($pdo, $notification_id, $user_id)
{
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $stmt->execute([$notification_id, $user_id]);
}

/**
 * Automatic matching logic.
 */
function runAutoMatch($pdo, $new_item_id, $type)
{
    if ($type === 'lost') {
        $stmt = $pdo->prepare('SELECT * FROM lost_items WHERE id = ?');
        $stmt->execute([$new_item_id]);
        $newItem = $stmt->fetch();
        if (!$newItem) return;

        $oppositeStmt = $pdo->query(
            "SELECT * FROM found_items WHERE status = 'unclaimed' ORDER BY id DESC"
        );
    } else {
        $stmt = $pdo->prepare('SELECT * FROM found_items WHERE id = ?');
        $stmt->execute([$new_item_id]);
        $newItem = $stmt->fetch();
        if (!$newItem) return;

        $oppositeStmt = $pdo->query(
            "SELECT * FROM lost_items WHERE status = 'active' ORDER BY id DESC"
        );
    }

    $newKeywords = explode(' ', strtolower($newItem['item_name'] . ' ' . ($newItem['description'] ?? '')));
    $newKeywords = array_unique(array_filter($newKeywords));

    while ($opposite = $oppositeStmt->fetch()) {
        $score = 0;

        if ($type === 'lost') {
            $oppositeDate     = $opposite['date_found'];
            $oppositeLocation = $opposite['location_found'];
        } else {
            $oppositeDate     = $opposite['date_lost'];
            $oppositeLocation = $opposite['location_lost'];
        }

        // Same category: +40 points
        if ($newItem['category'] === $opposite['category']) {
            $score += 40;
        }

        // Keyword matching: +30 points
        $oppositeText = strtolower($opposite['item_name'] . ' ' . ($opposite['description'] ?? ''));
        $matchCount = 0;
        foreach ($newKeywords as $keyword) {
            if (strlen($keyword) < 3) continue;
            if (strpos($oppositeText, $keyword) !== false) {
                $matchCount++;
            }
        }
        if ($matchCount > 0) {
            $score += min(30, $matchCount * 10);
        }

        // Date proximity: +20 points
        try {
            $d1 = new DateTime($newItem['date_lost'] ?? $newItem['date_found']);
            $d2 = new DateTime($oppositeDate);
            $diff = abs($d1->getTimestamp() - $d2->getTimestamp());
            $daysDiff = $diff / (60 * 60 * 24);
            if ($daysDiff <= 7) {
                $score += 20;
            } elseif ($daysDiff <= 14) {
                $score += 10;
            }
        } catch (Exception $e) {
            // skip
        }

        // Location similarity: +10 points
        $newLocation = strtolower($newItem['location_lost'] ?? $newItem['location_found'] ?? '');
        $oppLocation = strtolower($oppositeLocation ?? '');
        if ($newLocation && $oppLocation) {
            if ($newLocation === $oppLocation
                || strpos($newLocation, $oppLocation) !== false
                || strpos($oppLocation, $newLocation) !== false) {
                $score += 10;
            } else {
                $newWords = explode(' ', $newLocation);
                $oppWords = explode(' ', $oppLocation);
                foreach ($newWords as $nw) {
                    if (strlen($nw) < 3) continue;
                    $nwSound = soundex($nw);
                    foreach ($oppWords as $ow) {
                        if (strlen($ow) < 3) continue;
                        if ($nwSound === soundex($ow)) {
                            $score += 10;
                            break 2;
                        }
                    }
                }
            }
        }

        // If score >= 50, record the match
        if ($score >= 50) {
            if ($type === 'lost') {
                $lostId        = $new_item_id;
                $foundId       = $opposite['id'];
                $notifyUserId  = $opposite['user_id'];
            } else {
                $lostId        = $opposite['id'];
                $foundId       = $new_item_id;
                $notifyUserId  = $opposite['user_id'];
            }

            $checkStmt = $pdo->prepare(
                'SELECT id FROM matches WHERE lost_item_id = ? AND found_item_id = ?'
            );
            $checkStmt->execute([$lostId, $foundId]);
            if (!$checkStmt->fetch()) {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO matches (lost_item_id, found_item_id, match_score) VALUES (?, ?, ?)'
                );
                $insertStmt->execute([$lostId, $foundId, $score]);

                $itemName    = htmlspecialchars($newItem['item_name']);
                $oppItemName = htmlspecialchars($opposite['item_name']);
                $message     = "Potential match found! Your reported item '{$itemName}' may match '{$oppItemName}' (Score: {$score}%).";
                sendNotification($pdo, $notifyUserId, $message, 'match_found', $lostId);
            }
        }
    }
}

/**
 * Handle file upload with security validation.
 * Accepts the file input NAME (string) — e.g. uploadItemPhoto('photo')
 * Returns the stored filename or null on failure.
 */
function uploadItemPhoto($fileInputName)
{
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$fileInputName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['error_msg'] = 'File upload error. Please try again.';
        return null;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        $_SESSION['error_msg'] = 'File size must not exceed 5MB.';
        return null;
    }

    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mime     = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mime, $allowedMimes)) {
        $_SESSION['error_msg'] = 'Only image files (JPG, PNG, GIF, WEBP) are allowed.';
        return null;
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = bin2hex(random_bytes(16)) . '.' . strtolower($ext);

    $uploadDir = __DIR__ . '/../uploads/items/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        $_SESSION['error_msg'] = 'Failed to save the uploaded file.';
        return null;
    }

    return $filename;
}

/**
 * Get the URL path for an uploaded item photo.
 */
function getItemPhotoUrl($photo, $base = '')
{
    if ($photo) {
        return $base . 'uploads/items/' . htmlspecialchars($photo);
    }
    return $base . 'assets/img/placeholder.svg';
}

/**
 * Get a human-readable status badge HTML.
 */
function statusBadge($status)
{
    $map = [
        'active'    => 'bg-primary',
        'unclaimed' => 'bg-secondary',
        'matched'   => 'bg-info',
        'claimed'   => 'bg-warning text-dark',
        'returned'  => 'bg-success',
        'closed'    => 'bg-dark',
        'disposed'  => 'bg-danger',
        'pending'   => 'bg-warning text-dark',
        'approved'  => 'bg-success',
        'rejected'  => 'bg-danger',
    ];

    $class = $map[$status] ?? 'bg-secondary';
    $label = ucfirst($status);
    return "<span class=\"badge {$class}\">{$label}</span>";
}

/**
 * Display a success or error message from session flash data.
 */
function displayMessage()
{
    $html = '';
    if (isset($_SESSION['success_msg'])) {
        $html .= '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        $html .= htmlspecialchars($_SESSION['success_msg']);
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        unset($_SESSION['success_msg']);
    }
    if (isset($_SESSION['error_msg'])) {
        $html .= '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
        $html .= htmlspecialchars($_SESSION['error_msg']);
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        unset($_SESSION['error_msg']);
    }
    return $html;
}