<?php
require_once 'config/config.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

// Handle POST login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($usernameOrEmail) || empty($password)) {
        $error = 'Please enter your username/email and password.';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, username, email, password, role, status FROM users WHERE (username = ? OR email = ?) AND status = 1");
            $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['logged_in'] = true;
                logActivity('Login', 'User logged in from ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
                header('Location: ' . BASE_URL . '/pages/dashboard.php');
                exit;
            } else {
                $error = 'Invalid username/email or password.';
            }
        } catch (Exception $e) {
            $error = 'Database error. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>EastPanel - Login</title>

    <!-- Custom fonts -->
    <link href="<?= BASE_URL ?>/RuangAdmin-master/vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom styles -->
    <link href="<?= BASE_URL ?>/RuangAdmin-master/css/ruang-admin.min.css" rel="stylesheet">

    <style>
        .bg-gradient-login {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 40%, #0f3460 70%, #533483 100%);
            min-height: 100vh;
        }
        .login-card {
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0,0,0,.4);
        }
        .login-brand-icon {
            font-size: 3rem;
            color: #4e73df;
        }
    </style>
</head>
<body id="page-top" class="bg-gradient-login">

<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-xl-5 col-lg-6 col-md-8">

            <div class="card o-hidden border-0 shadow-lg login-card">
                <div class="card-body p-0">
                    <div class="p-5">

                        <!-- Brand -->
                        <div class="text-center mb-4">
                            <div class="login-brand-icon mb-0">
                                <img src="<?= BASE_URL ?>/RuangAdmin-master/img/logo1_fix.png" alt="Brand Icon" class="img-fluid" style="max-width: 200px;">
                            </div>
                            <p class="text-muted small">Server Control Panel</p>
                        </div>

                        <hr>

                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle mr-2"></i><?= htmlspecialchars($error) ?>
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($success) ?>
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                        <?php endif; ?>

                        <form class="user" method="POST" action="">
                            <div class="form-group">
                                <input type="text" class="form-control form-control-user" 
                                       id="username" name="username" 
                                       placeholder="Username or Email Address"
                                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                       required autofocus>
                            </div>
                            <div class="form-group">
                                <input type="password" class="form-control form-control-user"
                                       id="password" name="password"
                                       placeholder="Password"
                                       required>
                            </div>
                            <div class="form-group">
                                <div class="custom-control custom-checkbox small">
                                    <input type="checkbox" class="custom-control-input" id="rememberMe" name="remember">
                                    <label class="custom-control-label" for="rememberMe">Remember Me</label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-user btn-block">
                                <i class="fas fa-sign-in-alt mr-2"></i> Login
                            </button>
                        </form>

                        <hr>

                        <div class="text-center">
                            <small class="text-muted">
                                <?= APP_NAME ?> v<?= APP_VERSION ?> &mdash; Secure Server Management
                            </small>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Bootstrap core JavaScript-->
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery/jquery.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/vendor/jquery-easing/jquery.easing.min.js"></script>
<script src="<?= BASE_URL ?>/RuangAdmin-master/js/ruang-admin.min.js"></script>

</body>
</html>
