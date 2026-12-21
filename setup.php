<?php
require_once 'config/config.php';

$messages = [];
$errors   = [];

function runStep($label, $callable) {
    global $messages, $errors;
    try {
        $callable();
        $messages[] = $label;
    } catch (Exception $e) {
        $errors[] = $label . ': ' . $e->getMessage();
    }
}

// Step 1: Create database
runStep('Create database <code>eastpanel_db</code>', function () {
    $pdo = getRootDB();
    if (!$pdo) throw new Exception('Cannot connect to MySQL. Check DB_USER/DB_PASS in config.php.');
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `eastpanel_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
});

// Step 2: Create tables
runStep('Create table <code>users</code>', function () {
    $db = getDB();
    $db->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `username`   VARCHAR(50)  NOT NULL UNIQUE,
        `email`      VARCHAR(100) NOT NULL UNIQUE,
        `password`   VARCHAR(255) NOT NULL,
        `role`       ENUM('admin','user') NOT NULL DEFAULT 'user',
        `avatar`     VARCHAR(255) DEFAULT NULL,
        `status`     TINYINT(1) NOT NULL DEFAULT 1,
        `last_login` DATETIME DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

runStep('Create table <code>domains</code>', function () {
    $db = getDB();
    $db->exec("CREATE TABLE IF NOT EXISTS `domains` (
        `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `domain`     VARCHAR(255) NOT NULL UNIQUE,
        `type`       ENUM('domain','subdomain') NOT NULL DEFAULT 'domain',
        `ssl`        TINYINT(1) NOT NULL DEFAULT 0,
        `status`     TINYINT(1) NOT NULL DEFAULT 1,
        `user_id`    INT UNSIGNED DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

runStep('Create table <code>backups</code>', function () {
    $db = getDB();
    $db->exec("CREATE TABLE IF NOT EXISTS `backups` (
        `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `filename`    VARCHAR(255) NOT NULL,
        `type`        ENUM('full','database','files') NOT NULL DEFAULT 'full',
        `size`        BIGINT UNSIGNED DEFAULT 0,
        `description` TEXT DEFAULT NULL,
        `status`      ENUM('pending','complete','failed') NOT NULL DEFAULT 'complete',
        `user_id`     INT UNSIGNED DEFAULT NULL,
        `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

runStep('Create table <code>activity_log</code>', function () {
    $db = getDB();
    $db->exec("CREATE TABLE IF NOT EXISTS `activity_log` (
        `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id`    INT UNSIGNED DEFAULT NULL,
        `action`     VARCHAR(100) NOT NULL,
        `details`    TEXT DEFAULT NULL,
        `ip_address` VARCHAR(45) DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
});

// Step 3: Insert default admin user
runStep('Insert default admin user (<code>admin / admin123</code>)', function () {
    $db = getDB();
    $existing = $db->prepare("SELECT id FROM users WHERE username = 'admin'");
    $existing->execute();
    if ($existing->fetch()) {
        // Already exists — skip
        return;
    }
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, 'admin', 1)");
    $stmt->execute(['admin', 'admin@eastpanel.local', $hash]);
});

$allDone = empty($errors);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>EastPanel - Setup</title>
    <link href="<?= BASE_URL ?>/RuangAdmin-master/vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Nunito:400,600,700,800" rel="stylesheet">
    <link href="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/RuangAdmin-master/css/ruang-admin.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 60%, #0f3460 100%); min-height: 100vh; }
        .setup-card { border-radius: 1rem; box-shadow: 0 1rem 3rem rgba(0,0,0,.4); max-width: 640px; margin: 3rem auto; }
        .step-ok  { color: #1cc88a; }
        .step-err { color: #e74a3b; }
    </style>
</head>
<body id="page-top">
<div class="container">
<div class="card setup-card">
    <div class="card-header bg-primary py-3 text-center">
        <h4 class="text-white mb-0"><i class="fas fa-shield-alt mr-2"></i><?= APP_NAME ?> Setup</h4>
    </div>
    <div class="card-body p-4">

        <h5 class="mb-3">Setup Results</h5>
        <ul class="list-group mb-4">
            <?php foreach ($messages as $msg): ?>
            <li class="list-group-item d-flex align-items-center">
                <i class="fas fa-check-circle step-ok mr-3 fa-lg"></i>
                <span><?= $msg ?></span>
            </li>
            <?php endforeach; ?>
            <?php foreach ($errors as $err): ?>
            <li class="list-group-item d-flex align-items-center">
                <i class="fas fa-times-circle step-err mr-3 fa-lg"></i>
                <span><?= htmlspecialchars($err) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($allDone): ?>
        <div class="alert alert-success">
            <h5 class="mb-1"><i class="fas fa-check-double mr-2"></i>Setup Complete!</h5>
            <p class="mb-2">Default credentials: <strong>admin / admin123</strong></p>
            <a href="<?= BASE_URL ?>/login.php" class="btn btn-success btn-sm">
                <i class="fas fa-sign-in-alt mr-1"></i> Click here to Login
            </a>
        </div>
        <div class="alert alert-warning small mb-0">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            <strong>Security notice:</strong> Delete or protect <code>setup.php</code> after initial setup.
        </div>
        <?php else: ?>
        <div class="alert alert-danger">
            <h5 class="mb-1"><i class="fas fa-times-circle mr-2"></i>Setup encountered errors.</h5>
            <p class="mb-1">Please fix the issues above and <a href="setup.php">run setup again</a>.</p>
        </div>
        <?php endif; ?>

    </div>
    <div class="card-footer text-center text-muted small">
        <?= APP_NAME ?> v<?= APP_VERSION ?>
    </div>
</div>
</div>

<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery/jquery.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
