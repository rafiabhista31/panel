<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$menuItems = [
    ['file' => 'dashboard.php',    'label' => 'Dashboard',        'icon' => 'fa-tachometer-alt',   'href' => BASE_URL . '/pages/dashboard.php',   'admin' => false],
    ['file' => 'file-manager.php', 'label' => 'File Manager',     'icon' => 'fa-folder-open',      'href' => BASE_URL . '/pages/file-manager.php', 'admin' => false],
    ['file' => 'database.php',     'label' => 'Database Manager', 'icon' => 'fa-database',         'href' => BASE_URL . '/pages/database.php',     'admin' => false],
    ['file' => 'users.php',        'label' => 'User Management',  'icon' => 'fa-users',            'href' => BASE_URL . '/pages/users.php',        'admin' => true],
    ['file' => 'domains.php',      'label' => 'Domain Manager',   'icon' => 'fa-globe',            'href' => BASE_URL . '/pages/domains.php',      'admin' => false],
    ['file' => 'backup.php',       'label' => 'Backup Manager',   'icon' => 'fa-archive',          'href' => BASE_URL . '/pages/backup.php',       'admin' => false],
    ['file' => 'profile.php',      'label' => 'Profile',          'icon' => 'fa-user-circle',      'href' => BASE_URL . '/pages/profile.php',      'admin' => false],
];
?>
<style>
#accordionSidebar .sidebar-brand {
    height: 5.5rem;
    padding: 0.25rem 0.75rem;
    overflow: hidden;
}
#accordionSidebar .sidebar-brand .sidebar-brand-icon {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}
#accordionSidebar .sidebar-brand .sidebar-brand-icon img {
    width: 155px;
    max-width: 100%;
    height: auto;
    max-height: none;
    object-fit: contain;
}
#accordionSidebar.toggled .sidebar-brand {
    height: 4.5rem;
    padding: 0.25rem 0.4rem;
}
#accordionSidebar.toggled .sidebar-brand .sidebar-brand-icon img {
    width: 88px;
}
</style>
<ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">

    <!-- Sidebar Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= BASE_URL ?>/pages/dashboard.php">
        <div class="sidebar-brand-icon">
            <img src="<?= BASE_URL ?>/RuangAdmin-master/img/logo1_fix.png" alt="Brand Icon">
        </div>
    </a>

    <!-- Divider -->
    <hr class="sidebar-divider my-0">

    <?php foreach ($menuItems as $item): ?>
        <?php if ($item['admin'] && !isAdmin()) continue; ?>
        <li class="nav-item <?= ($currentPage === $item['file']) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= $item['href'] ?>">
                <i class="fas <?= $item['icon'] ?> fa-fw"></i>
                <span><?= $item['label'] ?></span>
            </a>
        </li>
    <?php endforeach; ?>

    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>

    <!-- Version Info -->
    <hr class="sidebar-divider">
    <div class="sidebar-heading text-center" style="font-size:0.65rem; color:#b7b9cc; padding-bottom:1rem;">
        <?= APP_NAME ?> v<?= APP_VERSION ?>
    </div>

</ul>
