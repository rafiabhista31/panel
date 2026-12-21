<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
$currentUser = getCurrentUser();

$pageTitle = 'Profile & Settings';

$avatarSrc = BASE_URL . '/RuangAdmin-master/img/boy.png';
if (!empty($currentUser['avatar'])) {
    $avatarSrc = BASE_URL . '/storage/uploads/' . htmlspecialchars($currentUser['avatar']);
}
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
    <style>
        .avatar-wrapper {
            position: relative;
            display: inline-block;
        }
        .avatar-img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #4e73df;
            box-shadow: 0 4px 15px rgba(0,0,0,.15);
        }
        .profile-card-header {
            background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
        }
        .strength-bar { height: 6px; border-radius: 3px; transition: all .3s; }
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
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 bg-transparent">
                            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Profile</li>
                        </ol>
                    </nav>
                </div>

                <div id="alertArea"></div>

                <div class="row">

                    <!-- Profile Card -->
                    <div class="col-lg-4 mb-4">
                        <div class="card shadow">
                            <div class="card-body profile-card-header text-white text-center py-5 rounded-top">
                                <div class="avatar-wrapper mb-3">
                                    <img src="<?= $avatarSrc ?>" class="avatar-img" alt="Avatar" id="avatarPreview">
                                </div>
                                <h4 class="mb-1"><?= htmlspecialchars($currentUser['username'] ?? 'User') ?></h4>
                                <p class="mb-1 small opacity-75"><?= htmlspecialchars($currentUser['email'] ?? '') ?></p>
                                <span class="badge badge-light text-primary px-3 py-1">
                                    <i class="fas fa-<?= ($currentUser['role'] ?? '') === 'admin' ? 'shield-alt' : 'user' ?> mr-1"></i>
                                    <?= ucfirst(htmlspecialchars($currentUser['role'] ?? 'user')) ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="text-muted"><i class="fas fa-id-card fa-fw mr-1"></i> User ID</td>
                                        <td><strong><?= (int)($currentUser['id'] ?? 0) ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted"><i class="fas fa-calendar fa-fw mr-1"></i> Member Since</td>
                                        <td><strong><?= date('M d, Y', strtotime($currentUser['created_at'] ?? 'now')) ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted"><i class="fas fa-circle fa-fw mr-1"></i> Status</td>
                                        <td><span class="badge badge-success">Active</span></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Forms -->
                    <div class="col-lg-8">

                        <!-- Edit Profile -->
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-user-edit mr-2"></i>Edit Profile Information
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Display Name</label>
                                    <input type="text" id="profileUsername" class="form-control"
                                           value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Email Address</label>
                                    <input type="email" id="profileEmail" class="form-control"
                                           value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>">
                                </div>
                                <button type="button" class="btn btn-primary" onclick="updateProfile()">
                                    <i class="fas fa-save mr-1"></i>Save Profile
                                </button>
                            </div>
                        </div>

                        <!-- Change Password -->
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-warning">
                                    <i class="fas fa-lock mr-2"></i>Change Password
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Current Password</label>
                                    <div class="input-group">
                                        <input type="password" id="currentPass" class="form-control" placeholder="Enter current password">
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('currentPass')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>New Password</label>
                                    <div class="input-group">
                                        <input type="password" id="newPass" class="form-control"
                                               placeholder="Min 8 characters" oninput="checkStrength(this.value)">
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('newPass')">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="mt-1">
                                        <div class="strength-bar bg-secondary w-100" id="strengthBar"></div>
                                        <small id="strengthLabel" class="text-muted"></small>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Confirm New Password</label>
                                    <input type="password" id="confirmPass" class="form-control" placeholder="Repeat new password">
                                </div>
                                <button type="button" class="btn btn-warning" onclick="changePassword()">
                                    <i class="fas fa-key mr-1"></i>Change Password
                                </button>
                            </div>
                        </div>

                        <!-- Session Info -->
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-info">
                                    <i class="fas fa-info-circle mr-2"></i>Session Information
                                </h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-bordered mb-0">
                                    <tr>
                                        <td class="font-weight-bold" width="160">Session ID</td>
                                        <td><code><?= substr(session_id(), 0, 16) ?>...</code></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold">PHP Version</td>
                                        <td><?= phpversion() ?></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold">Your IP</td>
                                        <td><?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'Unknown') ?></td>
                                    </tr>
                                    <tr>
                                        <td class="font-weight-bold">Server Time</td>
                                        <td><?= date('Y-m-d H:i:s T') ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                    </div><!-- /.col-lg-8 -->
                </div><!-- /.row -->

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

<a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>

<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery/jquery.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/js/ruang-admin.min.js"></script>
<script>
var BASE_URL = '<?= BASE_URL ?>';

function showAlert(msg, type) {
    type = type || 'success';
    $('#alertArea').html(
        '<div class="alert alert-' + type + ' alert-dismissible fade show">' +
        msg + '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>'
    );
    $('html,body').animate({ scrollTop: 0 }, 300);
    if (type === 'success') {
        setTimeout(function() {
            $('#alertArea .alert').fadeOut(500, function() { $(this).remove(); });
        }, 4000);
    }
}

function updateProfile() {
    var data = {
        action:   'update_profile',
        username: $('#profileUsername').val().trim(),
        email:    $('#profileEmail').val().trim()
    };
    if (!data.username || !data.email) {
        showAlert('Username and email are required.', 'danger'); return;
    }
    $.post(BASE_URL + '/api/users.php', data, function(res) {
        if (res.success) {
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Update failed.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function changePassword() {
    var current = $('#currentPass').val();
    var newp    = $('#newPass').val();
    var confirm = $('#confirmPass').val();

    if (!current || !newp) { showAlert('All password fields are required.', 'danger'); return; }
    if (newp.length < 8)   { showAlert('New password must be at least 8 characters.', 'danger'); return; }
    if (newp !== confirm)  { showAlert('Passwords do not match.', 'danger'); return; }

    $.post(BASE_URL + '/api/users.php', {
        action:           'change_password',
        current_password: current,
        new_password:     newp,
        confirm_password: confirm
    }, function(res) {
        if (res.success) {
            $('#currentPass, #newPass, #confirmPass').val('');
            showAlert('<i class="fas fa-check mr-1"></i>' + res.message);
        } else {
            showAlert(res.error || 'Password change failed.', 'danger');
        }
    }, 'json').fail(function() { showAlert('Request failed.', 'danger'); });
}

function togglePass(id) {
    var el = document.getElementById(id);
    el.type = el.type === 'password' ? 'text' : 'password';
}

function checkStrength(pass) {
    var bar   = document.getElementById('strengthBar');
    var label = document.getElementById('strengthLabel');
    var score = 0;
    if (pass.length >= 8)  score++;
    if (pass.length >= 12) score++;
    if (/[A-Z]/.test(pass)) score++;
    if (/[0-9]/.test(pass)) score++;
    if (/[^A-Za-z0-9]/.test(pass)) score++;

    var levels = [
        { pct: '20%', cls: 'bg-danger',  text: 'Very Weak' },
        { pct: '40%', cls: 'bg-warning', text: 'Weak' },
        { pct: '60%', cls: 'bg-info',    text: 'Fair' },
        { pct: '80%', cls: 'bg-primary', text: 'Strong' },
        { pct: '100%',cls: 'bg-success', text: 'Very Strong' },
    ];
    if (pass.length === 0) {
        bar.style.width = '0';
        bar.className = 'strength-bar bg-secondary w-100';
        label.textContent = '';
        return;
    }
    var lvl = levels[Math.min(score - 1, 4)] || levels[0];
    bar.style.width = lvl.pct;
    bar.className = 'strength-bar ' + lvl.cls;
    label.textContent = lvl.text;
    label.className = 'small ' + lvl.cls.replace('bg-', 'text-');
}
</script>
</body>
</html>
