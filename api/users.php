<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if (empty($action)) {
    $json = json_decode(file_get_contents('php://input'), true);
    if ($json) $action = $json['action'] ?? '';
}

try {
    $db = getDB();

    switch ($action) {

        // ----------------------------------------------------------------
        case 'list': {
            $stmt = $db->query(
                "SELECT id, username, email, role, status, created_at FROM users ORDER BY id DESC"
            );
            $users = $stmt->fetchAll();
            jsonResponse(['data' => $users]);
        }

        // ----------------------------------------------------------------
        case 'get': {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            $stmt = $db->prepare(
                "SELECT id, username, email, role, status, avatar, created_at, updated_at FROM users WHERE id = ?"
            );
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            if (!$user) jsonResponse(['error' => 'User not found'], 404);
            jsonResponse(['user' => $user]);
        }

        // ----------------------------------------------------------------
        case 'create': {
            $username = trim($_POST['username'] ?? '');
            $email    = trim($_POST['email']    ?? '');
            $password = $_POST['password'] ?? '';
            $role     = $_POST['role']     ?? 'user';
            $status   = isset($_POST['status']) ? (int)$_POST['status'] : 1;

            // Validation
            if ($username === '' || $email === '' || $password === '') {
                jsonResponse(['error' => 'Username, email and password are required'], 400);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonResponse(['error' => 'Invalid email address'], 400);
            }
            if (strlen($password) < 8) {
                jsonResponse(['error' => 'Password must be at least 8 characters'], 400);
            }
            if (!in_array($role, ['admin', 'user'], true)) {
                jsonResponse(['error' => 'Invalid role'], 400);
            }

            // Uniqueness checks
            $chk = $db->prepare("SELECT id FROM users WHERE username = ?");
            $chk->execute([$username]);
            if ($chk->fetch()) jsonResponse(['error' => 'Username already exists'], 400);

            $chk = $db->prepare("SELECT id FROM users WHERE email = ?");
            $chk->execute([$email]);
            if ($chk->fetch()) jsonResponse(['error' => 'Email already exists'], 400);

            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins = $db->prepare(
                "INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, ?, ?)"
            );
            $ins->execute([$username, $email, $hashed, $role, $status]);
            $newId = $db->lastInsertId();

            logActivity('user_create', "Created user: $username");
            jsonResponse(['success' => true, 'message' => "User '$username' created", 'id' => $newId]);
        }

        // ----------------------------------------------------------------
        case 'update': {
            $id     = (int)($_POST['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            if (!$user) jsonResponse(['error' => 'User not found'], 404);

            $username = trim($_POST['username'] ?? $user['username']);
            $email    = trim($_POST['email']    ?? $user['email']);
            $role     = $_POST['role']   ?? $user['role'];
            $status   = isset($_POST['status']) ? (int)$_POST['status'] : (int)$user['status'];
            $password = $_POST['password'] ?? '';

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonResponse(['error' => 'Invalid email address'], 400);
            }
            if (!in_array($role, ['admin', 'user'], true)) {
                jsonResponse(['error' => 'Invalid role'], 400);
            }

            // Check uniqueness (excluding self)
            $chk = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $chk->execute([$username, $id]);
            if ($chk->fetch()) jsonResponse(['error' => 'Username already taken'], 400);

            $chk = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $chk->execute([$email, $id]);
            if ($chk->fetch()) jsonResponse(['error' => 'Email already taken'], 400);

            if (!empty($password)) {
                if (strlen($password) < 8) {
                    jsonResponse(['error' => 'Password must be at least 8 characters'], 400);
                }
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $upd = $db->prepare(
                    "UPDATE users SET username=?, email=?, role=?, status=?, password=?, updated_at=NOW() WHERE id=?"
                );
                $upd->execute([$username, $email, $role, $status, $hashed, $id]);
            } else {
                $upd = $db->prepare(
                    "UPDATE users SET username=?, email=?, role=?, status=?, updated_at=NOW() WHERE id=?"
                );
                $upd->execute([$username, $email, $role, $status, $id]);
            }

            logActivity('user_update', "Updated user ID: $id");
            jsonResponse(['success' => true, 'message' => 'User updated successfully']);
        }

        // ----------------------------------------------------------------
        case 'delete': {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            // Cannot delete own account
            if ($id === (int)($_SESSION['user_id'] ?? 0)) {
                jsonResponse(['error' => 'Cannot delete your own account'], 403);
            }

            // Check target user exists
            $chk = $db->prepare("SELECT role FROM users WHERE id = ?");
            $chk->execute([$id]);
            $target = $chk->fetch();
            if (!$target) jsonResponse(['error' => 'User not found'], 404);

            // If deleting an admin, ensure at least one other admin remains
            if ($target['role'] === 'admin') {
                $countStmt = $db->query("SELECT COUNT(*) FROM users WHERE role='admin' AND status=1");
                if ((int)$countStmt->fetchColumn() <= 1) {
                    jsonResponse(['error' => 'Cannot delete the last admin account'], 403);
                }
            }

            $del = $db->prepare("DELETE FROM users WHERE id = ?");
            $del->execute([$id]);

            logActivity('user_delete', "Deleted user ID: $id");
            jsonResponse(['success' => true, 'message' => 'User deleted']);
        }

        // ----------------------------------------------------------------
        case 'toggle': {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            $stmt = $db->prepare("SELECT status, role FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            if (!$user) jsonResponse(['error' => 'User not found'], 404);

            // Prevent disabling the last active admin
            if ($user['role'] === 'admin' && $user['status'] == 1) {
                $countStmt = $db->query("SELECT COUNT(*) FROM users WHERE role='admin' AND status=1");
                if ((int)$countStmt->fetchColumn() <= 1) {
                    jsonResponse(['error' => 'Cannot disable the last active admin'], 403);
                }
            }

            $newStatus = $user['status'] == 1 ? 0 : 1;
            $upd = $db->prepare("UPDATE users SET status=?, updated_at=NOW() WHERE id=?");
            $upd->execute([$newStatus, $id]);

            logActivity('user_toggle', "Toggled user ID $id to status $newStatus");
            jsonResponse(['success' => true, 'status' => $newStatus]);
        }

        // ----------------------------------------------------------------
        case 'update_profile': {
            $id    = (int)($_SESSION['user_id'] ?? 0);
            $email = trim($_POST['email'] ?? '');
            $name  = trim($_POST['username'] ?? '');

            if ($id <= 0) jsonResponse(['error' => 'Not logged in'], 401);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonResponse(['error' => 'Invalid email'], 400);
            }

            // Build dynamic update
            $fields = [];
            $params = [];
            if ($name !== '') { $fields[] = 'username = ?'; $params[] = $name; }
            if ($email !== '') {
                // Uniqueness check
                $chk = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $chk->execute([$email, $id]);
                if ($chk->fetch()) jsonResponse(['error' => 'Email already taken'], 400);
                $fields[] = 'email = ?'; $params[] = $email;
            }
            if (empty($fields)) jsonResponse(['error' => 'Nothing to update'], 400);

            $fields[] = 'updated_at = NOW()';
            $params[] = $id;
            $db->prepare("UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);

            // Update session
            if ($name !== '') $_SESSION['username'] = $name;
            if ($email !== '') $_SESSION['email']   = $email;

            logActivity('profile_update', "Updated profile for user ID $id");
            jsonResponse(['success' => true, 'message' => 'Profile updated successfully']);
        }

        // ----------------------------------------------------------------
        case 'change_password': {
            $id          = (int)($_SESSION['user_id'] ?? 0);
            $currentPass = $_POST['current_password'] ?? '';
            $newPass     = $_POST['new_password']     ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            if ($id <= 0) jsonResponse(['error' => 'Not logged in'], 401);
            if ($currentPass === '' || $newPass === '') {
                jsonResponse(['error' => 'Current and new password required'], 400);
            }
            if (strlen($newPass) < 8) {
                jsonResponse(['error' => 'New password must be at least 8 characters'], 400);
            }
            if ($newPass !== $confirmPass) {
                jsonResponse(['error' => 'Passwords do not match'], 400);
            }

            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch();
            if (!$user || !password_verify($currentPass, $user['password'])) {
                jsonResponse(['error' => 'Current password is incorrect'], 400);
            }

            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $db->prepare("UPDATE users SET password=?, updated_at=NOW() WHERE id=?")->execute([$hashed, $id]);

            logActivity('change_password', "Password changed for user ID $id");
            jsonResponse(['success' => true, 'message' => 'Password changed successfully']);
        }

        // ----------------------------------------------------------------
        default:
            jsonResponse(['error' => 'Unknown action: ' . htmlspecialchars($action)], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
