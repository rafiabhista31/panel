<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
if (!isAdmin()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}
$currentUser = getCurrentUser();

$pageTitle = 'User Management';

// Load users
$users = [];
try {
    $db = getDB();
    $stmt = $db->query("SELECT id, username, email, role, status, created_at FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll();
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
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#addUserModal">
                        <i class="fas fa-user-plus fa-sm mr-1"></i> Add New User
                    </button>
                </div>

                <div id="alertArea"></div>

                <!-- Users Table -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-users mr-2"></i>All Users
                            <span class="badge badge-primary ml-2"><?= count($users) ?></span>
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered dataTable" id="usersTable" width="100%">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td><?= (int)$u['id'] ?></td>
                                        <td>
                                            <i class="fas fa-user fa-fw text-primary mr-1"></i>
                                            <?= htmlspecialchars($u['username']) ?>
                                            <?php if ((int)$u['id'] === (int)($_SESSION['user_id'] ?? 0)): ?>
                                                <span class="badge badge-primary ml-1">You</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($u['email']) ?></td>
                                        <td>
                                            <?php if ($u['role'] === 'admin'): ?>
                                                <span class="badge badge-danger">Admin</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($u['status']): ?>
                                                <span class="badge badge-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('Y-m-d', strtotime($u['created_at'])) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info"
                                                    onclick="openEditUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)"
                                                    title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-warning"
                                                    onclick="toggleUser(<?= (int)$u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>')"
                                                    title="Toggle Status">
                                                <i class="fas fa-toggle-<?= $u['status'] ? 'on' : 'off' ?>"></i>
                                            </button>
                                            <?php if ((int)$u['id'] !== (int)($_SESSION['user_id'] ?? 0)): ?>
                                            <button class="btn btn-sm btn-danger"
                                                    onclick="deleteUser(<?= (int)$u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>')"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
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

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus mr-2"></i>Add New User</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Username <span class="text-danger">*</span></label>
                    <input type="text" id="addUsername" class="form-control" placeholder="johndoe" required>
                </div>
                <div class="form-group">
                    <label>Email <span class="text-danger">*</span></label>
                    <input type="email" id="addEmail" class="form-control" placeholder="john@example.com" required>
                </div>
                <div class="form-group">
                    <label>Password <span class="text-danger">*</span></label>
                    <input type="password" id="addPassword" class="form-control" placeholder="Min 8 characters" required>
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Role</label>
                        <select id="addRole" class="form-control">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group col-6">
                        <label>Status</label>
                        <select id="addStatus" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createUser()">
                    <i class="fas fa-user-plus mr-1"></i>Create User
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-edit mr-2"></i>Edit User</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editUserId">
                <div class="form-group">
                    <label>Username <span class="text-danger">*</span></label>
                    <input type="text" id="editUsername" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email <span class="text-danger">*</span></label>
                    <input type="email" id="editEmail" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>New Password <small class="text-muted">(leave blank to keep current)</small></label>
                    <input type="password" id="editPassword" class="form-control" placeholder="Min 8 characters">
                </div>
                <div class="form-row">
                    <div class="form-group col-6">
                        <label>Role</label>
                        <select id="editRole" class="form-control">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group col-6">
                        <label>Status</label>
                        <select id="editStatus" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-info" onclick="updateUser()">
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
    if ($('#usersTable').length) {
        $('#usersTable').DataTable({ pageLength: 25, order: [[0, 'desc']] });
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

function createUser() {
    var data = {
        action:   'create',
        username: $('#addUsername').val().trim(),
        email:    $('#addEmail').val().trim(),
        password: $('#addPassword').val(),
        role:     $('#addRole').val(),
        status:   $('#addStatus').val()
    };
    if (!data.username || !data.email || !data.password) {
        showAlert('Username, email, and password are required.', 'danger'); return;
    }
    $.post(BASE_URL + '/api/users.php', data, function(res) {
        if (res.success) {
            $('#addUserModal').modal('hide');
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error creating user.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function openEditUser(user) {
    $('#editUserId').val(user.id);
    $('#editUsername').val(user.username);
    $('#editEmail').val(user.email);
    $('#editPassword').val('');
    $('#editRole').val(user.role);
    $('#editStatus').val(user.status);
    $('#editUserModal').modal('show');
}

function updateUser() {
    var data = {
        action:   'update',
        id:       $('#editUserId').val(),
        username: $('#editUsername').val().trim(),
        email:    $('#editEmail').val().trim(),
        password: $('#editPassword').val(),
        role:     $('#editRole').val(),
        status:   $('#editStatus').val()
    };
    $.post(BASE_URL + '/api/users.php', data, function(res) {
        if (res.success) {
            $('#editUserModal').modal('hide');
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error updating user.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function toggleUser(id, username) {
    if (!confirm('Toggle status for user "' + username + '"?')) return;
    $.post(BASE_URL + '/api/users.php', { action: 'toggle', id: id }, function(res) {
        if (res.success) {
            showAlert('<i class="fas fa-check mr-1"></i>User status toggled.');
        } else {
            showAlert(res.error || 'Error toggling user.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function deleteUser(id, username) {
    if (!confirm('Delete user "' + username + '"? This cannot be undone.')) return;
    $.post(BASE_URL + '/api/users.php', { action: 'delete', id: id }, function(res) {
        if (res.success) {
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Error deleting user.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}
</script>
</body>
</html>
