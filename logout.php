<?php
require_once 'config/config.php';

if (isset($_SESSION['user_id'])) {
    // Log the logout before destroying session
    try {
        $db = getDB();
        $userId = $_SESSION['user_id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $db->prepare("INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, 'Logout', 'User logged out', $ip]);
    } catch (Exception $e) {
        // silent
    }
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

header('Location: ' . BASE_URL . '/login.php');
exit;
