<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if (empty($action)) {
    $json = json_decode(file_get_contents('php://input'), true);
    if ($json) $action = $json['action'] ?? '';
}

/**
 * Validate a domain name (supports standard domains and subdomains).
 */
function isValidDomain(string $domain): bool {
    // Strip scheme if accidentally included
    $domain = preg_replace('#^https?://#', '', $domain);
    $domain = rtrim($domain, '/');
    return (bool)filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
}

try {
    $db     = getDB();
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $isAdm  = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

    switch ($action) {

        // ----------------------------------------------------------------
        case 'list': {
            if ($isAdm) {
                // Admins see all domains
                $stmt = $db->query(
                    "SELECT d.id, d.domain, d.type, d.ssl, d.status, d.created_at, u.username AS owner
                     FROM domains d
                     LEFT JOIN users u ON d.user_id = u.id
                     ORDER BY d.id DESC"
                );
            } else {
                $stmt = $db->prepare(
                    "SELECT id, domain, type, ssl, status, created_at FROM domains
                     WHERE user_id = ? ORDER BY id DESC"
                );
                $stmt->execute([$userId]);
            }
            jsonResponse(['data' => $stmt->fetchAll()]);
        }

        // ----------------------------------------------------------------
        case 'create': {
            $domain = trim($_POST['domain'] ?? '');
            $type   = $_POST['type'] ?? 'domain';
            $ssl    = isset($_POST['ssl']) ? (int)(bool)$_POST['ssl'] : 0;

            if ($domain === '') jsonResponse(['error' => 'Domain name required'], 400);
            if (!isValidDomain($domain)) {
                jsonResponse(['error' => 'Invalid domain format'], 400);
            }
            if (!in_array($type, ['domain', 'subdomain'], true)) {
                jsonResponse(['error' => 'Invalid type (domain or subdomain)'], 400);
            }

            // Check for duplicate for this user
            $chk = $db->prepare("SELECT id FROM domains WHERE domain = ? AND user_id = ?");
            $chk->execute([$domain, $userId]);
            if ($chk->fetch()) jsonResponse(['error' => 'Domain already registered'], 400);

            $ins = $db->prepare(
                "INSERT INTO domains (user_id, domain, type, ssl, status) VALUES (?, ?, ?, ?, 1)"
            );
            $ins->execute([$userId, $domain, $type, $ssl]);
            $newId = $db->lastInsertId();

            logActivity('domain_create', "Added domain: $domain");
            jsonResponse(['success' => true, 'message' => "Domain '$domain' added", 'id' => $newId]);
        }

        // ----------------------------------------------------------------
        case 'update': {
            $id     = (int)($_POST['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            // Fetch existing — user can only update own unless admin
            if ($isAdm) {
                $stmt = $db->prepare("SELECT * FROM domains WHERE id = ?");
                $stmt->execute([$id]);
            } else {
                $stmt = $db->prepare("SELECT * FROM domains WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $userId]);
            }
            $domain = $stmt->fetch();
            if (!$domain) jsonResponse(['error' => 'Domain not found or access denied'], 404);

            $type   = $_POST['type']   ?? $domain['type'];
            $ssl    = isset($_POST['ssl'])    ? (int)(bool)$_POST['ssl']    : (int)$domain['ssl'];
            $status = isset($_POST['status']) ? (int)(bool)$_POST['status'] : (int)$domain['status'];

            if (!in_array($type, ['domain', 'subdomain'], true)) {
                jsonResponse(['error' => 'Invalid type'], 400);
            }

            $upd = $db->prepare(
                "UPDATE domains SET type=?, ssl=?, status=? WHERE id=?"
            );
            $upd->execute([$type, $ssl, $status, $id]);

            logActivity('domain_update', "Updated domain ID: $id");
            jsonResponse(['success' => true, 'message' => 'Domain updated']);
        }

        // ----------------------------------------------------------------
        case 'delete': {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            if ($isAdm) {
                $stmt = $db->prepare("SELECT id, domain FROM domains WHERE id = ?");
                $stmt->execute([$id]);
            } else {
                $stmt = $db->prepare("SELECT id, domain FROM domains WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $userId]);
            }
            $row = $stmt->fetch();
            if (!$row) jsonResponse(['error' => 'Domain not found or access denied'], 404);

            $db->prepare("DELETE FROM domains WHERE id = ?")->execute([$id]);
            logActivity('domain_delete', "Deleted domain: " . $row['domain']);
            jsonResponse(['success' => true, 'message' => 'Domain deleted']);
        }

        // ----------------------------------------------------------------
        default:
            jsonResponse(['error' => 'Unknown action: ' . htmlspecialchars($action)], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
