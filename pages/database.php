<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
$currentUser = getCurrentUser();

$pageTitle = 'Database Manager';

// Get list of databases via API internally
$databases = [];
try {
    $rootDb = getRootDB();
    if ($rootDb) {
        $systemDbs = ['information_schema', 'mysql', 'performance_schema', 'sys'];
        $stmt = $rootDb->query("SELECT SCHEMA_NAME AS schema_name, DEFAULT_CHARACTER_SET_NAME AS charset
                                FROM information_schema.schemata ORDER BY SCHEMA_NAME");
        $rows = $stmt->fetchAll();
        foreach ($rows as $row) {
            $name = $row['schema_name'] ?? $row['SCHEMA_NAME'] ?? '';
            if (!$name || in_array(strtolower($name), $systemDbs)) continue;
            $t = $rootDb->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?");
            $t->execute([$name]);
            $tableCount = (int)$t->fetchColumn();
            $s = $rootDb->prepare("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size
                                   FROM information_schema.tables WHERE table_schema = ? GROUP BY table_schema");
            $s->execute([$name]);
            $size = $s->fetchColumn() ?? 0;
            $databases[] = [
                'name'    => $name,
                'tables'  => $tableCount,
                'size'    => $size . ' MB',
                'charset' => $row['charset'] ?? $row['CHARSET'] ?? 'utf8mb4',
            ];
        }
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
                    <div>
                        <button class="btn btn-primary btn-sm mr-1" data-toggle="modal" data-target="#createDbModal">
                            <i class="fas fa-plus fa-sm mr-1"></i> New Database
                        </button>
                        <button class="btn btn-info btn-sm" data-toggle="modal" data-target="#createUserModal">
                            <i class="fas fa-user-plus fa-sm mr-1"></i> New DB User
                        </button>
                    </div>
                </div>

                <!-- Alert area -->
                <div id="alertArea"></div>

                <!-- Database List -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-database mr-2"></i>MySQL Databases
                            <span class="badge badge-primary ml-2"><?= count($databases) ?></span>
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($databases)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-database fa-4x text-gray-300 mb-3"></i>
                                <p class="text-muted">No user databases found. Create one to get started.</p>
                                <button class="btn btn-primary" data-toggle="modal" data-target="#createDbModal">
                                    <i class="fas fa-plus mr-1"></i> Create Database
                                </button>
                            </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered dataTable" id="dbTable" width="100%">
                                <thead>
                                    <tr>
                                        <th>Database Name</th>
                                        <th>Tables</th>
                                        <th>Size</th>
                                        <th>Charset</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($databases as $db): ?>
                                    <tr>
                                        <td>
                                            <i class="fas fa-database text-primary mr-2"></i>
                                            <strong><?= htmlspecialchars($db['name']) ?></strong>
                                            <?php if ($db['name'] === DB_NAME): ?>
                                                <span class="badge badge-info ml-1">system</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= (int)$db['tables'] ?></td>
                                        <td><?= htmlspecialchars($db['size']) ?></td>
                                        <td><span class="badge badge-secondary"><?= htmlspecialchars($db['charset']) ?></span></td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/api/database.php?action=export&db=<?= urlencode($db['name']) ?>"
                                               class="btn btn-sm btn-success" title="Export SQL">
                                                <i class="fas fa-download"></i> Export
                                            </a>
                                            <button class="btn btn-sm btn-info"
                                                    onclick="viewTables('<?= htmlspecialchars($db['name'], ENT_QUOTES) ?>')"
                                                    title="View Tables">
                                                <i class="fas fa-table"></i> Tables
                                            </button>
                                            <?php if ($db['name'] !== DB_NAME): ?>
                                            <button class="btn btn-sm btn-danger"
                                                    onclick="dropDb('<?= htmlspecialchars($db['name'], ENT_QUOTES) ?>')"
                                                    title="Drop Database">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tables View Card (hidden by default) -->
                <div class="card shadow mb-4 d-none" id="tablesCard">
                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                        <h6 class="m-0 font-weight-bold text-info">
                            <i class="fas fa-table mr-2"></i>Tables in: <span id="tablesDbName"></span>
                        </h6>
                        <button class="btn btn-secondary btn-sm" onclick="$('#tablesCard').addClass('d-none')">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered" id="tablesTable">
                                <thead>
                                    <tr>
                                        <th>Table Name</th>
                                        <th>Rows</th>
                                        <th>Size (KB)</th>
                                        <th>Engine</th>
                                        <th>Collation</th>
                                    </tr>
                                </thead>
                                <tbody id="tablesBody"></tbody>
                            </table>
                        </div>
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

<!-- Create Database Modal -->
<div class="modal fade" id="createDbModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-database mr-2"></i>Create New Database</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Database Name <span class="text-danger">*</span></label>
                    <input type="text" id="newDbName" class="form-control" placeholder="my_database"
                           pattern="[a-zA-Z0-9_]+" required>
                    <small class="text-muted">Only letters, numbers, underscore allowed.</small>
                </div>
                <div class="form-group">
                    <label>Character Set</label>
                    <select id="newDbCharset" class="form-control">
                        <option value="utf8mb4" selected>utf8mb4 (Recommended)</option>
                        <option value="utf8">utf8</option>
                        <option value="latin1">latin1</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createDatabase()">
                    <i class="fas fa-plus mr-1"></i>Create Database
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Create DB User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus mr-2"></i>Create Database User</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Username <span class="text-danger">*</span></label>
                    <input type="text" id="dbUsername" class="form-control" placeholder="dbuser" required>
                </div>
                <div class="form-group">
                    <label>Password <span class="text-danger">*</span></label>
                    <input type="password" id="dbPassword" class="form-control" placeholder="Strong password" required>
                </div>
                <div class="form-group">
                    <label>Host</label>
                    <input type="text" id="dbHost" class="form-control" value="localhost">
                </div>
                <div class="form-group">
                    <label>Assign to Database <span class="text-danger">*</span></label>
                    <select id="dbAssignTo" class="form-control">
                        <?php foreach ($databases as $db): ?>
                        <option value="<?= htmlspecialchars($db['name']) ?>"><?= htmlspecialchars($db['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Privileges</label>
                    <select id="dbPrivilege" class="form-control">
                        <option value="ALL">ALL PRIVILEGES</option>
                        <option value="SELECT">SELECT only</option>
                        <option value="SELECT,INSERT,UPDATE,DELETE">SELECT, INSERT, UPDATE, DELETE</option>
                        <option value="READ ONLY">READ ONLY</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-info" onclick="createDbUser()">
                    <i class="fas fa-user-plus mr-1"></i>Create User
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
    if ($('#dbTable').length) {
        $('#dbTable').DataTable({ pageLength: 25, order: [[0, 'asc']] });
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

function createDatabase() {
    var name    = $('#newDbName').val().trim();
    var charset = $('#newDbCharset').val();
    if (!name) { showAlert('Database name is required.', 'danger'); return; }

    $.post(BASE_URL + '/api/database.php', { action: 'create', name: name, charset: charset }, function(res) {
        if (res.success) {
            $('#createDbModal').modal('hide');
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error creating database.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function dropDb(name) {
    if (!confirm('DROP DATABASE `' + name + '`?\n\nThis will PERMANENTLY DELETE all tables and data!')) return;
    if (!confirm('Are you absolutely sure? This cannot be undone!')) return;

    $.post(BASE_URL + '/api/database.php', { action: 'drop', name: name }, function(res) {
        if (res.success) {
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error dropping database.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function createDbUser() {
    var data = {
        action:    'create_user',
        username:  $('#dbUsername').val().trim(),
        password:  $('#dbPassword').val(),
        host:      $('#dbHost').val().trim() || 'localhost',
        database:  $('#dbAssignTo').val(),
        privilege: $('#dbPrivilege').val()
    };
    if (!data.username || !data.password) { showAlert('Username and password are required.', 'danger'); return; }

    $.post(BASE_URL + '/api/database.php', data, function(res) {
        if (res.success) {
            $('#createUserModal').modal('hide');
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error creating user.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function viewTables(dbName) {
    $('#tablesDbName').text(dbName);
    $('#tablesBody').html('<tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>');
    $('#tablesCard').removeClass('d-none');
    $('html, body').animate({ scrollTop: $('#tablesCard').offset().top - 20 }, 400);

    $.get(BASE_URL + '/api/database.php', { action: 'tables', db: dbName }, function(res) {
        var html = '';
        if (res.tables && res.tables.length > 0) {
            $.each(res.tables, function(i, t) {
                html += '<tr>';
                html += '<td><i class="fas fa-table text-info mr-1"></i>' + $('<span>').text(t.name).html() + '</td>';
                html += '<td>' + (t.rows || 0) + '</td>';
                html += '<td>' + (t.size || 0) + ' KB</td>';
                html += '<td><span class="badge badge-secondary">' + $('<span>').text(t.engine || '').html() + '</span></td>';
                html += '<td><small>' + $('<span>').text(t.collation || '').html() + '</small></td>';
                html += '</tr>';
            });
        } else {
            html = '<tr><td colspan="5" class="text-center text-muted">No tables found.</td></tr>';
        }
        $('#tablesBody').html(html);
    }, 'json').fail(function() {
        $('#tablesBody').html('<tr><td colspan="5" class="text-danger text-center">Failed to load tables.</td></tr>');
    });
}
</script>
</body>
</html>
