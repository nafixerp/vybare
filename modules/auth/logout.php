<?php
session_start();
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Log logout time
if (isset($_SESSION['user_code'])) {
    try {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE userhist SET time2 = CURTIME() WHERE code = ? AND tdate = CURDATE() AND time2 IS NULL ORDER BY time1 DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_code']]);
    } catch (PDOException $e) {
        // silently fail
    }
}

session_destroy();
redirect('modules/auth/login.php');
