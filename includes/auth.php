<?php
require_once dirname(__DIR__) . '/config/config.php';

function checkLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) return null;
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, email, role, avatar, created_at FROM users WHERE id = ? AND status = 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
