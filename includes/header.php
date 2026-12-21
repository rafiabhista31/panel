<?php
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
$currentUser = getCurrentUser();

// Fetch last 3 activity logs if DB available
$notifications = [];
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT a.action, a.details, a.created_at, u.username 
                          FROM activity_log a 
                          LEFT JOIN users u ON a.user_id = u.id 
                          ORDER BY a.created_at DESC LIMIT 3");
    $stmt->execute();
    $notifications = $stmt->fetchAll();
} catch (Exception $e) {
    $notifications = [];
}

$avatarSrc = BASE_URL . '/RuangAdmin-master/img/boy.png';
if (!empty($currentUser['avatar'])) {
    $avatarSrc = BASE_URL . '/storage/uploads/' . htmlspecialchars($currentUser['avatar']);
}
?>
<nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

    <!-- Sidebar Toggle (Topbar) -->
    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
        <i class="fa fa-bars"></i>
    </button>

    <!-- Topbar Search -->
    <form class="d-none d-sm-inline-block form-inline mr-auto ml-md-3 my-2 my-md-0 mw-100 navbar-search">
        <div class="input-group">
            <input type="text" class="form-control bg-light border-0 small" placeholder="Search..." 
                   aria-label="Search" aria-describedby="basic-addon2">
            <div class="input-group-append">
                <button class="btn btn-primary" type="button">
                    <i class="fas fa-search fa-sm"></i>
                </button>
            </div>
        </div>
    </form>

    <!-- Topbar Navbar -->
    <ul class="navbar-nav ml-auto">

        <!-- Search Dropdown (Mobile) -->
        <li class="nav-item dropdown no-arrow d-sm-none">
            <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button"
               data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-search fa-fw"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in"
                 aria-labelledby="searchDropdown">
                <form class="form-inline mr-auto w-100 navbar-search">
                    <div class="input-group">
                        <input type="text" class="form-control bg-light border-0 small"
                               placeholder="Search for..." aria-label="Search">
                        <div class="input-group-append">
                            <button class="btn btn-primary" type="button">
                                <i class="fas fa-search fa-sm"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </li>

        <!-- Notifications Dropdown -->
        <li class="nav-item dropdown no-arrow mx-1">
            <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button"
               data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-bell fa-fw"></i>
                <?php if (count($notifications) > 0): ?>
                <span class="badge badge-danger badge-counter"><?= count($notifications) ?></span>
                <?php endif; ?>
            </a>
            <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
                 aria-labelledby="alertsDropdown">
                <h6 class="dropdown-header">Recent Activity</h6>
                <?php if (empty($notifications)): ?>
                <a class="dropdown-item d-flex align-items-center" href="#">
                    <div class="mr-3">
                        <div class="icon-circle bg-primary">
                            <i class="fas fa-info-circle text-white"></i>
                        </div>
                    </div>
                    <div>
                        <div class="small text-gray-500">System</div>
                        <span>No recent activity</span>
                    </div>
                </a>
                <?php else: ?>
                    <?php foreach ($notifications as $n): ?>
                    <a class="dropdown-item d-flex align-items-center" href="#">
                        <div class="mr-3">
                            <div class="icon-circle bg-warning">
                                <i class="fas fa-exclamation-triangle text-white"></i>
                            </div>
                        </div>
                        <div>
                            <div class="small text-gray-500"><?= htmlspecialchars($n['username'] ?? 'System') ?> &mdash; <?= date('M d, H:i', strtotime($n['created_at'])) ?></div>
                            <span><?= htmlspecialchars($n['action']) ?>: <?= htmlspecialchars($n['details']) ?></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
                <a class="dropdown-item text-center small text-gray-500" href="<?= BASE_URL ?>/pages/dashboard.php">View All</a>
            </div>
        </li>

        <div class="topbar-divider d-none d-sm-block"></div>

        <!-- User Information -->
        <li class="nav-item dropdown no-arrow">
            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
               data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <span class="mr-2 d-none d-lg-inline text-gray-600 small">
                    <?= htmlspecialchars($currentUser['username'] ?? 'User') ?>
                </span>
                <img class="img-profile rounded-circle" src="<?= $avatarSrc ?>" alt="Avatar"
                     style="width:32px;height:32px;object-fit:cover;">
            </a>
            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                 aria-labelledby="userDropdown">
                <a class="dropdown-item" href="<?= BASE_URL ?>/pages/profile.php">
                    <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                    Profile
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="<?= BASE_URL ?>/logout.php">
                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                    Logout
                </a>
            </div>
        </li>

    </ul>
</nav>
