<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();

$SYSTEM_DBS = ['information_schema', 'mysql', 'performance_schema', 'sys'];

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if (empty($action)) {
    $json = json_decode(file_get_contents('php://input'), true);
    if ($json) $action = $json['action'] ?? '';
}

/**
 * Generate a SQL dump for a database (CREATE TABLE + INSERTs).
 */
function generateSQLDump(string $dbName): string {
    $db = getRootDB();
    if (!$db) throw new RuntimeException('DB connection failed');

    $db->exec("USE `$dbName`");
    $sql  = "-- EastPanel SQL Dump\n";
    $sql .= "-- Database: `$dbName`\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $sql .= "SET NAMES utf8mb4;\n";
    $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        // DROP + CREATE
        $sql .= "-- Table: `$table`\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $createRow = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
        $sql .= $createRow[1] . ";\n\n";

        // INSERT data
        $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_NUM);
        if (!empty($rows)) {
            $cols = $db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
            $colList = '`' . implode('`, `', $cols) . '`';
            $sql .= "INSERT INTO `$table` ($colList) VALUES\n";
            $valueLines = [];
            foreach ($rows as $row) {
                $escaped = array_map(function($v) use ($db) {
                    if ($v === null) return 'NULL';
                    return "'" . addslashes($v) . "'";
                }, $row);
                $valueLines[] = '(' . implode(', ', $escaped) . ')';
            }
            $sql .= implode(",\n", $valueLines) . ";\n\n";
        }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    return $sql;
}

try {
    switch ($action) {

        // ----------------------------------------------------------------
        case 'list': {
            $db = getRootDB();
            if (!$db) jsonResponse(['error' => 'DB connection failed'], 500);

            $stmt = $db->query("SELECT SCHEMA_NAME AS schema_name, DEFAULT_CHARACTER_SET_NAME AS charset
                                FROM information_schema.schemata
                                ORDER BY SCHEMA_NAME");
            $rows = $stmt->fetchAll();

            $databases = [];
            foreach ($rows as $row) {
                $name = $row['schema_name'] ?? $row['SCHEMA_NAME'] ?? '';
                // Skip system DBs
                if (!$name || in_array(strtolower($name), $GLOBALS['SYSTEM_DBS'], true)) continue;

                // Get table count
                $t = $db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?");
                $t->execute([$name]);
                $tableCount = (int)$t->fetchColumn();

                // Get size (MB)
                $s = $db->prepare("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size
                                   FROM information_schema.tables
                                   WHERE table_schema = ? GROUP BY table_schema");
                $s->execute([$name]);
                $size = $s->fetchColumn() ?? 0;

                $databases[] = [
                    'name'    => $name,
                    'tables'  => $tableCount,
                    'size'    => $size . ' MB',
                    'charset' => $row['charset'] ?? $row['CHARSET'] ?? 'utf8mb4',
                ];
            }
            jsonResponse(['databases' => $databases]);
        }

        // ----------------------------------------------------------------
        case 'tables': {
            $dbName = trim($_GET['db'] ?? '');
            if ($dbName === '') jsonResponse(['error' => 'Database name required'], 400);
            if (in_array(strtolower($dbName), $GLOBALS['SYSTEM_DBS'], true)) {
                jsonResponse(['error' => 'Access denied to system database'], 403);
            }

            $db = getRootDB();
            if (!$db) jsonResponse(['error' => 'DB connection failed'], 500);

            $stmt = $db->prepare(
                "SELECT table_name AS name,
                        table_rows AS `rows`,
                        ROUND((data_length + index_length) / 1024, 2) AS size,
                        engine,
                        table_collation AS collation
                 FROM information_schema.tables
                 WHERE table_schema = ?
                 ORDER BY table_name"
            );
            $stmt->execute([$dbName]);
            $tables = $stmt->fetchAll();

            jsonResponse(['tables' => $tables]);
        }

        // ----------------------------------------------------------------
        case 'create': {
            $name    = trim($_POST['name']    ?? '');
            $charset = trim($_POST['charset'] ?? 'utf8mb4');

            if ($name === '') jsonResponse(['error' => 'Database name required'], 400);
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
                jsonResponse(['error' => 'Invalid database name (alphanumeric + underscore only)'], 400);
            }
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
                jsonResponse(['error' => 'Invalid charset'], 400);
            }

            $db = getRootDB();
            if (!$db) jsonResponse(['error' => 'DB connection failed'], 500);

            $db->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET `$charset` COLLATE `{$charset}_unicode_ci`");
            logActivity('db_create', "Created database: $name");
            jsonResponse(['success' => true, 'message' => "Database '$name' created"]);
        }

        // ----------------------------------------------------------------
        case 'drop': {
            $name = trim($_POST['name'] ?? '');
            if ($name === '') jsonResponse(['error' => 'Database name required'], 400);
            if (strtolower($name) === 'eastpanel_db') {
                jsonResponse(['error' => 'Cannot drop EastPanel system database'], 403);
            }
            if (in_array(strtolower($name), $GLOBALS['SYSTEM_DBS'], true)) {
                jsonResponse(['error' => 'Cannot drop system database'], 403);
            }

            $db = getRootDB();
            if (!$db) jsonResponse(['error' => 'DB connection failed'], 500);

            $db->exec("DROP DATABASE IF EXISTS `$name`");
            logActivity('db_drop', "Dropped database: $name");
            jsonResponse(['success' => true, 'message' => "Database '$name' dropped"]);
        }

        // ----------------------------------------------------------------
        case 'create_user': {
            $username  = trim($_POST['username']  ?? '');
            $password  = $_POST['password']  ?? '';
            $host      = trim($_POST['host']      ?? 'localhost');
            $database  = trim($_POST['database']  ?? '');
            $privilege = trim($_POST['privilege']  ?? 'ALL');

            if ($username === '' || $password === '') {
                jsonResponse(['error' => 'Username and password required'], 400);
            }
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
                jsonResponse(['error' => 'Invalid username'], 400);
            }
            if ($database === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
                jsonResponse(['error' => 'Invalid database name'], 400);
            }
            $allowed = ['ALL', 'SELECT', 'SELECT,INSERT', 'SELECT,INSERT,UPDATE',
                        'SELECT,INSERT,UPDATE,DELETE', 'READ ONLY'];
            if (!in_array(strtoupper($privilege), $allowed, true) &&
                !preg_match('/^[A-Z ,]+$/', $privilege)) {
                jsonResponse(['error' => 'Invalid privilege'], 400);
            }

            $db = getRootDB();
            if (!$db) jsonResponse(['error' => 'DB connection failed'], 500);

            $escapedPass = $db->quote($password);
            $db->exec("CREATE USER IF NOT EXISTS '$username'@'$host' IDENTIFIED BY $escapedPass");
            $priv = strtoupper($privilege) === 'READ ONLY' ? 'SELECT' : strtoupper($privilege);
            $db->exec("GRANT $priv ON `$database`.* TO '$username'@'$host'");
            $db->exec("FLUSH PRIVILEGES");

            logActivity('db_create_user', "Created user $username@$host for $database");
            jsonResponse(['success' => true, 'message' => "User '$username'@'$host' created with $priv on '$database'"]);
        }

        // ----------------------------------------------------------------
        case 'export': {
            $dbName = trim($_GET['db'] ?? '');
            if ($dbName === '') jsonResponse(['error' => 'Database name required'], 400);
            if (in_array(strtolower($dbName), $GLOBALS['SYSTEM_DBS'], true)) {
                jsonResponse(['error' => 'Cannot export system database'], 403);
            }
            if (strtolower($dbName) !== 'eastpanel_db' && !preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
                jsonResponse(['error' => 'Invalid database name'], 400);
            }

            $sqlDump = generateSQLDump($dbName);
            $filename = $dbName . '_' . date('Ymd_His') . '.sql';

            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($sqlDump));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            ob_clean(); flush();
            echo $sqlDump;
            exit;
        }

        // ----------------------------------------------------------------
        default:
            jsonResponse(['error' => 'Unknown action: ' . htmlspecialchars($action)], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
