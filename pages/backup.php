<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
$currentUser = getCurrentUser();

$pageTitle = 'Backup Manager';

// Load backups
$backups = [];
try {
    $db = getDB();
    $stmt = $db->query("SELECT id, filename, size, type, description, created_at FROM backups ORDER BY id DESC");
    $backups = $stmt->fetchAll();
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
    <style>
        .backup-type-full     { background: #4e73df; }
        .backup-type-database { background: #1cc88a; }
        .backup-type-files    { background: #f6c23e; color:#333; }
    </style>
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
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createBackupModal">
                        <i class="fas fa-plus fa-sm mr-1"></i> Create Backup
                    </button>
                </div>

                <div id="alertArea"></div>

                <!-- Progress Bar (hidden) -->
                <div class="card shadow mb-4 d-none" id="progressCard">
                    <div class="card-body py-3">
                        <p class="mb-2 font-weight-bold text-primary"><i class="fas fa-cog fa-spin mr-2"></i>Creating backup, please wait...</p>
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                 id="progressBar" role="progressbar" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Backups</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= count($backups) ?></div>
                                    </div>
                                    <div class="col-auto"><i class="fas fa-archive fa-2x text-gray-300"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Database Backups</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= count(array_filter($backups, fn($b) => $b['type'] === 'database')) ?>
                                        </div>
                                    </div>
                                    <div class="col-auto"><i class="fas fa-database fa-2x text-gray-300"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Full Backups</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= count(array_filter($backups, fn($b) => $b['type'] === 'full')) ?>
                                        </div>
                                    </div>
                                    <div class="col-auto"><i class="fas fa-hdd fa-2x text-gray-300"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Backups Table -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-archive mr-2"></i>Backup History
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($backups)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-archive fa-4x text-gray-300 mb-3"></i>
                                <p class="text-muted">No backups yet. Create your first backup.</p>
                                <button class="btn btn-primary" data-toggle="modal" data-target="#createBackupModal">
                                    <i class="fas fa-plus mr-1"></i> Create Backup
                                </button>
                            </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered dataTable" id="backupTable" width="100%">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Filename</th>
                                        <th>Type</th>
                                        <th>Size</th>
                                        <th>Description</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backups as $b): ?>
                                    <tr>
                                        <td><?= (int)$b['id'] ?></td>
                                        <td>
                                            <i class="fas fa-file-archive text-primary mr-1"></i>
                                            <small><?= htmlspecialchars($b['filename']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge badge-pill backup-type-<?= htmlspecialchars($b['type']) ?> text-white px-2 py-1">
                                                <?= ucfirst(htmlspecialchars($b['type'])) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($b['size'] ?: '—') ?></td>
                                        <td>
                                            <small><?= htmlspecialchars($b['description'] ?: '—') ?></small>
                                        </td>
                                        <td><?= date('Y-m-d H:i', strtotime($b['created_at'])) ?></td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/api/backup.php?action=download&id=<?= (int)$b['id'] ?>"
                                               class="btn btn-sm btn-success" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <button class="btn btn-sm btn-danger"
                                                    onclick="deleteBackup(<?= (int)$b['id'] ?>, '<?= htmlspecialchars($b['filename'], ENT_QUOTES) ?>')"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div><!-- /.container-fluid -->
        </div><!-- /#content -->
        <footer class="sticky-footer bg-white">
            <div class="container my-auto">
                <div class="copyright text-center my-auto">
                    <span><?= APP_NAME ?> v<?= APP_VERSION ?> &copy; <?= date('Y') ?></span>
                </div>
            </div>
        </footer>
    </div><!-- /#content-wrapper -->
</div><!-- /#wrapper -->

<!-- Create Backup Modal -->
<div class="modal fade" id="createBackupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-archive mr-2"></i>Create New Backup</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Backup Type</label>
                    <select id="backupType" class="form-control">
                        <option value="full">Full Backup (Database + Files)</option>
                        <option value="database">Database Only (.sql)</option>
                        <option value="files">Files Only (.zip)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description <small class="text-muted">(optional)</small></label>
                    <input type="text" id="backupDesc" class="form-control" placeholder="e.g. Before update">
                </div>
                <div class="alert alert-info small mb-0">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Full Backup</strong> creates a zip containing both database SQL dump and all uploaded files.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createBackup()">
                    <i class="fas fa-archive mr-1"></i>Start Backup
                </button>
            </div>
        </div>
    </div>
</div>

<a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>

<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery/jquery.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/js/ruang-admin.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/datatables/jquery.dataTables.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/datatables/dataTables.bootstrap4.min.js"></script>
<script>
var BASE_URL = '<?= BASE_URL ?>';

$(document).ready(function() {
    if ($('#backupTable').length) {
        $('#backupTable').DataTable({ pageLength: 25, order: [[5, 'desc']] });
    }
});

function showAlert(msg, type) {
    type = type || 'success';
    $('#alertArea').html(
        '<div class="alert alert-' + type + ' alert-dismissible fade show">' +
        msg + '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>'
    );
    if (type === 'success') {
        setTimeout(function() { location.reload(); }, 2000);
    }
}

function createBackup() {
    var type = $('#backupType').val();
    var desc = $('#backupDesc').val().trim();

    $('#createBackupModal').modal('hide');

    // Show progress bar animation
    $('#progressCard').removeClass('d-none');
    var pct = 0;
    var interval = setInterval(function() {
        pct = Math.min(pct + Math.random() * 15, 90);
        $('#progressBar').css('width', pct + '%').attr('aria-valuenow', pct);
    }, 300);

    $.post(BASE_URL + '/api/backup.php', { action: 'create', type: type, description: desc }, function(res) {
        clearInterval(interval);
        $('#progressBar').css('width', '100%');
        setTimeout(function() {
            $('#progressCard').addClass('d-none');
            if (res.success) {
                showAlert('<i class="fas fa-check-circle mr-1"></i>' + res.message);
            } else {
                showAlert(res.error || 'Backup failed.', 'danger');
            }
        }, 400);
    }, 'json').fail(function() {
        clearInterval(interval);
        $('#progressCard').addClass('d-none');
        showAlert('Backup request failed. Check server logs.', 'danger');
    });
}

function deleteBackup(id, filename) {
    if (!confirm('Delete backup "' + filename + '"?\nThis cannot be undone.')) return;
    $.post(BASE_URL + '/api/backup.php', { action: 'delete', id: id }, function(res) {
        if (res.success) {
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error deleting backup.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}
</script>
</body>
</html>
