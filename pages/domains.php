<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
$currentUser = getCurrentUser();

$pageTitle = 'Domain Manager';

// Load domains
$domains = [];
try {
    $db     = getDB();
    $userId = (int)($_SESSION['user_id'] ?? 0);
    if (isAdmin()) {
        $stmt = $db->query("SELECT d.id, d.domain, d.type, d.ssl, d.status, d.created_at, u.username AS owner
                            FROM domains d LEFT JOIN users u ON d.user_id = u.id ORDER BY d.id DESC");
    } else {
        $stmt = $db->prepare("SELECT id, domain, type, ssl, status, created_at FROM domains WHERE user_id = ? ORDER BY id DESC");
        $stmt->execute([$userId]);
    }
    $domains = $stmt->fetchAll();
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
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addDomainModal">
                        <i class="fas fa-plus fa-sm mr-1"></i> Add Domain / Subdomain
                    </button>
                </div>

                <div id="alertArea"></div>

                <!-- Stats Row -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Domains</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= count($domains) ?></div>
                                    </div>
                                    <div class="col-auto"><i class="fas fa-globe fa-2x text-gray-300"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Active</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= count(array_filter($domains, fn($d) => $d['status'])) ?>
                                        </div>
                                    </div>
                                    <div class="col-auto"><i class="fas fa-check-circle fa-2x text-gray-300"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">SSL Enabled</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= count(array_filter($domains, fn($d) => $d['ssl'])) ?>
                                        </div>
                                    </div>
                                    <div class="col-auto"><i class="fas fa-lock fa-2x text-gray-300"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Subdomains</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= count(array_filter($domains, fn($d) => $d['type'] === 'subdomain')) ?>
                                        </div>
                                    </div>
                                    <div class="col-auto"><i class="fas fa-sitemap fa-2x text-gray-300"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Domains Table -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-globe mr-2"></i>Domains & Subdomains
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($domains)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-globe fa-4x text-gray-300 mb-3"></i>
                                <p class="text-muted">No domains yet. Add your first domain.</p>
                                <button class="btn btn-primary" data-toggle="modal" data-target="#addDomainModal">
                                    <i class="fas fa-plus mr-1"></i> Add Domain
                                </button>
                            </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered dataTable" id="domainsTable" width="100%">
                                <thead>
                                    <tr>
                                        <th>Domain</th>
                                        <th>Type</th>
                                        <th>SSL</th>
                                        <th>Status</th>
                                        <?php if (isAdmin()): ?><th>Owner</th><?php endif; ?>
                                        <th>Added</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($domains as $d): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-<?= $d['type'] === 'subdomain' ? 'sitemap' : 'globe' ?> text-primary mr-1"></i>
                                            <strong><?= htmlspecialchars($d['domain']) ?></strong>
                                        </td>
                                        <td>
                                            <?php if ($d['type'] === 'subdomain'): ?>
                                                <span class="badge badge-info">Subdomain</span>
                                            <?php else: ?>
                                                <span class="badge badge-primary">Domain</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($d['ssl']): ?>
                                                <span class="badge badge-success"><i class="fas fa-lock mr-1"></i>SSL</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><i class="fas fa-unlock mr-1"></i>No SSL</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($d['status']): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php if (isAdmin()): ?>
                                        <td><?= htmlspecialchars($d['owner'] ?? 'N/A') ?></td>
                                        <?php endif; ?>
                                        <td><?= date('Y-m-d', strtotime($d['created_at'])) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info"
                                                    onclick="openEditDomain(<?= htmlspecialchars(json_encode($d), ENT_QUOTES) ?>)"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger"
                                                    onclick="deleteDomain(<?= (int)$d['id'] ?>, '<?= htmlspecialchars($d['domain'], ENT_QUOTES) ?>')"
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

<!-- Add Domain Modal -->
<div class="modal fade" id="addDomainModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-globe mr-2"></i>Add Domain / Subdomain</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Domain Name <span class="text-danger">*</span></label>
                    <input type="text" id="newDomain" class="form-control" placeholder="example.com or sub.example.com" required>
                    <small class="text-muted">Enter full domain or subdomain (e.g. blog.example.com)</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Type</label>
                        <select id="newDomainType" class="form-control">
                            <option value="domain">Domain</option>
                            <option value="subdomain">Subdomain</option>
                        </select>
                    </div>
                    <div class="form-group col-6">
                        <label>SSL</label>
                        <select id="newDomainSsl" class="form-control">
                            <option value="0">No SSL</option>
                            <option value="1">SSL Enabled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addDomain()">
                    <i class="fas fa-plus mr-1"></i>Add Domain
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Domain Modal -->
<div class="modal fade" id="editDomainModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Edit Domain</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editDomainId">
                <div class="form-group">
                    <label>Domain</label>
                    <input type="text" id="editDomainName" class="form-control" readonly>
                </div>
                <div class="form-row">
                    <div class="form-group col-4">
                        <label>Type</label>
                        <select id="editDomainType" class="form-control">
                            <option value="domain">Domain</option>
                            <option value="subdomain">Subdomain</option>
                        </select>
                    </div>
                    <div class="form-group col-4">
                        <label>SSL</label>
                        <select id="editDomainSsl" class="form-control">
                            <option value="0">No SSL</option>
                            <option value="1">SSL Enabled</option>
                        </select>
                    </div>
                    <div class="form-group col-4">
                        <label>Status</label>
                        <select id="editDomainStatus" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-info" onclick="updateDomain()">
                    <i class="fas fa-save mr-1"></i>Save Changes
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
    if ($('#domainsTable').length) {
        $('#domainsTable').DataTable({ pageLength: 25, order: [[5, 'desc']] });
    }
});

function showAlert(msg, type) {
    type = type || 'success';
    $('#alertArea').html(
        '<div class="alert alert-' + type + ' alert-dismissible fade show">' +
        msg + '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>'
    );
    if (type === 'success') {
        setTimeout(function() { location.reload(); }, 1500);
    }
}

function addDomain() {
    var data = {
        action: 'create',
        domain: $('#newDomain').val().trim(),
        type:   $('#newDomainType').val(),
        ssl:    $('#newDomainSsl').val()
    };
    if (!data.domain) { showAlert('Domain name is required.', 'danger'); return; }

    $.post(BASE_URL + '/api/domains.php', data, function(res) {
        if (res.success) {
            $('#addDomainModal').modal('hide');
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error adding domain.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function openEditDomain(d) {
    $('#editDomainId').val(d.id);
    $('#editDomainName').val(d.domain);
    $('#editDomainType').val(d.type);
    $('#editDomainSsl').val(d.ssl);
    $('#editDomainStatus').val(d.status);
    $('#editDomainModal').modal('show');
}

function updateDomain() {
    var data = {
        action: 'update',
        id:     $('#editDomainId').val(),
        type:   $('#editDomainType').val(),
        ssl:    $('#editDomainSsl').val(),
        status: $('#editDomainStatus').val()
    };
    $.post(BASE_URL + '/api/domains.php', data, function(res) {
        if (res.success) {
            $('#editDomainModal').modal('hide');
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error updating domain.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function deleteDomain(id, domain) {
    if (!confirm('Delete domain "' + domain + '"? This cannot be undone.')) return;
    $.post(BASE_URL + '/api/domains.php', { action: 'delete', id: id }, function(res) {
        if (res.success) {
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error deleting domain.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}
</script>
</body>
</html>
