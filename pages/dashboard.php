<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
$currentUser = getCurrentUser();

$pageTitle = 'Dashboard';

// Stat: Total Files
$totalFiles = 0;
if (is_dir(UPLOAD_PATH)) {
    $files = array_diff(scandir(UPLOAD_PATH), ['.', '..']);
    $totalFiles = count($files);
}

// Stat: Databases
$totalDbs = 0;
try {
    $rootDb = getRootDB();
    if ($rootDb) {
        $stmt = $rootDb->query("SELECT COUNT(*) as cnt FROM information_schema.schemata WHERE schema_name NOT IN ('information_schema','mysql','performance_schema','sys')");
        $totalDbs = $stmt->fetch()['cnt'];
    }
} catch (Exception $e) {}

// Stat: Users
$totalUsers = 0;
try {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM users");
    $totalUsers = $stmt->fetch()['cnt'];
} catch (Exception $e) {}

// Stat: Domains
$totalDomains = 0;
try {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM domains");
    $totalDomains = $stmt->fetch()['cnt'];
} catch (Exception $e) {}

// Recent Activity
$activities = [];
try {
    $db = getDB();
    $stmt = $db->query("SELECT a.created_at, u.username, a.action, a.details, a.ip_address 
                        FROM activity_log a 
                        LEFT JOIN users u ON a.user_id = u.id 
                        ORDER BY a.created_at DESC LIMIT 10");
    $activities = $stmt->fetchAll();
} catch (Exception $e) {}

// Server Info
$phpVersion   = phpversion();
$serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$docRoot      = $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown';
$mysqlVersion = 'Unknown';
try {
    $rootDb = getRootDB();
    if ($rootDb) {
        $stmt = $rootDb->query("SELECT VERSION() as v");
        $mysqlVersion = $stmt->fetch()['v'];
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($pageTitle) ?> — <?= APP_NAME ?></title>
    <link href="<?= BASE_URL ?>/RuangAdmin-master/vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/RuangAdmin-master/css/ruang-admin.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/RuangAdmin-master/vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
</head>
<body id="page-top">
<div id="wrapper">
    <?php require_once dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php require_once dirname(__DIR__) . '/includes/header.php'; ?>
            <div class="container-fluid">

                <!-- Page Heading -->
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800"><?= htmlspecialchars($pageTitle) ?></h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 bg-transparent">
                            <li class="breadcrumb-item active"><?= htmlspecialchars($pageTitle) ?></li>
                        </ol>
                    </nav>
                </div>

                <!-- Stat Cards Row -->
                <div class="row">
                    <!-- Total Files -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Files</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalFiles ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-folder fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Databases -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Databases</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalDbs ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-database fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Users -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Users</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalUsers ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Domains -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Domains</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalDomains ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-globe fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts & Quick Actions Row -->
                <div class="row">
                    <!-- Storage Chart -->
                    <div class="col-lg-8 mb-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Storage Usage (Last 7 Days)</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-bar">
                                    <canvas id="storageChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Quick Actions -->
                    <div class="col-lg-4 mb-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <a href="<?= BASE_URL ?>/pages/file-manager.php" class="btn btn-primary btn-block mb-2">
                                    <i class="fas fa-upload fa-fw mr-2"></i> Upload File
                                </a>
                                <a href="<?= BASE_URL ?>/pages/database.php" class="btn btn-success btn-block mb-2">
                                    <i class="fas fa-database fa-fw mr-2"></i> New Database
                                </a>
                                <a href="<?= BASE_URL ?>/pages/users.php" class="btn btn-info btn-block mb-2">
                                    <i class="fas fa-user-plus fa-fw mr-2"></i> Add User
                                </a>
                                <a href="<?= BASE_URL ?>/pages/domains.php" class="btn btn-warning btn-block">
                                    <i class="fas fa-globe fa-fw mr-2"></i> Add Domain
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-12 mb-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
                            </div>
                            <div class="card-body">
                                <?php if (empty($activities)): ?>
                                    <p class="text-center text-muted my-4">No activity yet.</p>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered dataTable" id="activityTable" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th>Time</th>
                                                <th>User</th>
                                                <th>Action</th>
                                                <th>Details</th>
                                                <th>IP Address</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($activities as $a): ?>
                                            <tr>
                                                <td><?= date('Y-m-d H:i:s', strtotime($a['created_at'])) ?></td>
                                                <td><?= htmlspecialchars($a['username'] ?? 'System') ?></td>
                                                <td><?= htmlspecialchars($a['action']) ?></td>
                                                <td><?= htmlspecialchars($a['details']) ?></td>
                                                <td><?= htmlspecialchars($a['ip_address']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Server Info -->
                <div class="row">
                    <div class="col-12 mb-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Server Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <tbody>
                                            <tr>
                                                <th width="200">PHP Version</th>
                                                <td><?= htmlspecialchars($phpVersion) ?></td>
                                            </tr>
                                            <tr>
                                                <th>MySQL Version</th>
                                                <td><?= htmlspecialchars($mysqlVersion) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Server Software</th>
                                                <td><?= htmlspecialchars($serverSoftware) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Document Root</th>
                                                <td><?= htmlspecialchars($docRoot) ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /.container-fluid -->
        </div><!-- /#content -->

        <!-- Footer -->
        <footer class="sticky-footer bg-white">
            <div class="container my-auto">
                <div class="copyright text-center my-auto">
                    <span><?= APP_NAME ?> v<?= APP_VERSION ?> &copy; <?= date('Y') ?></span>
                </div>
            </div>
        </footer>
    </div><!-- /#content-wrapper -->
</div><!-- /#wrapper -->

<!-- Scroll to Top Button -->
<a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
</a>

<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery/jquery.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/js/ruang-admin.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/chart.js/Chart.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/datatables/jquery.dataTables.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/datatables/dataTables.bootstrap4.min.js"></script>
<script>
// Storage Chart
(function() {
    var days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    var data = days.map(() => Math.floor(Math.random() * 500 + 50));
    var ctx = document.getElementById('storageChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: days,
                datasets: [{
                    label: 'MB Used',
                    data: data,
                    backgroundColor: 'rgba(78,115,223,0.7)',
                    borderColor: 'rgba(78,115,223,1)',
                    borderWidth: 1
                }]
            },
            options: {
                maintainAspectRatio: false,
                scales: {
                    xAxes: [{ gridLines: { display: false } }],
                    yAxes: [{ ticks: { beginAtZero: true } }]
                },
                legend: { display: false }
            }
        });
    }
})();

// DataTable
$(document).ready(function() {
    if ($('#activityTable').length) {
        $('#activityTable').DataTable({
            pageLength: 10,
            order: [[0, 'desc']]
        });
    }
});
</script>
</body>
</html>
