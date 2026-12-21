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
 * Generate SQL dump for eastpanel_db.
 */
function generateSQLDumpBackup(string $dbName): string {
    $db = getRootDB();
    if (!$db) throw new RuntimeException('DB connection failed');

    $db->exec("USE `$dbName`");
    $sql  = "-- EastPanel SQL Backup\n";
    $sql .= "-- Database: `$dbName`\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $sql .= "SET NAMES utf8mb4;\n";
    $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $sql .= "-- Table: `$table`\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $createRow = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
        $sql .= $createRow[1] . ";\n\n";

        $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_NUM);
        if (!empty($rows)) {
            $cols = $db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
            $colList = '`' . implode('`, `', $cols) . '`';
            $sql .= "INSERT INTO `$table` ($colList) VALUES\n";
            $valueLines = [];
            foreach ($rows as $row) {
                $escaped = array_map(function($v) {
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

/**
 * Recursively add a directory to a ZipArchive.
 */
function addDirToZip(ZipArchive $zip, string $dir, string $base): void {
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($items as $item) {
        $real    = $item->getRealPath();
        $relPath = $base . '/' . str_replace('\\', '/', substr($real, strlen($dir) + 1));
        if ($item->isDir()) {
            $zip->addEmptyDir($relPath);
        } else {
            $zip->addFile($real, $relPath);
        }
    }
}

try {
    $db = getDB();

    switch ($action) {

        // ----------------------------------------------------------------
        case 'list': {
            $stmt = $db->query(
                "SELECT id, filename, size, type, description, created_at FROM backups ORDER BY id DESC"
            );
            jsonResponse(['data' => $stmt->fetchAll()]);
        }

        // ----------------------------------------------------------------
        case 'create': {
            $type        = $_POST['type']        ?? 'full';
            $description = trim($_POST['description'] ?? '');

            if (!in_array($type, ['full', 'database', 'files'], true)) {
                jsonResponse(['error' => 'Invalid backup type'], 400);
            }

            if (!is_dir(BACKUP_PATH)) {
                mkdir(BACKUP_PATH, 0755, true);
            }

            $timestamp = date('Ymd_His');
            $userId    = (int)($_SESSION['user_id'] ?? 0);

            $sqlContent = null;
            $zipPath    = null;
            $filename   = '';
            $finalPath  = '';
            $finalSize  = '0 B';

            if ($type === 'database') {
                // SQL only
                $filename   = "backup_database_{$timestamp}.sql";
                $finalPath  = BACKUP_PATH . '/' . $filename;
                $sqlContent = generateSQLDumpBackup(DB_NAME);
                file_put_contents($finalPath, $sqlContent);
                $finalSize = formatBytes(filesize($finalPath));

            } elseif ($type === 'files') {
                // Zip uploads
                $filename  = "backup_files_{$timestamp}.zip";
                $finalPath = BACKUP_PATH . '/' . $filename;
                $zip = new ZipArchive();
                if ($zip->open($finalPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    jsonResponse(['error' => 'Could not create zip file'], 500);
                }
                if (is_dir(UPLOAD_PATH)) {
                    addDirToZip($zip, UPLOAD_PATH, 'uploads');
                }
                $zip->close();
                $finalSize = formatBytes(filesize($finalPath));

            } elseif ($type === 'full') {
                // Both: SQL + uploads zip in one zip
                $filename  = "backup_full_{$timestamp}.zip";
                $finalPath = BACKUP_PATH . '/' . $filename;
                $zip = new ZipArchive();
                if ($zip->open($finalPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    jsonResponse(['error' => 'Could not create zip file'], 500);
                }

                // Add SQL dump
                $sqlContent = generateSQLDumpBackup(DB_NAME);
                $sqlFilename = DB_NAME . '_' . $timestamp . '.sql';
                $zip->addFromString($sqlFilename, $sqlContent);

                // Add uploads
                if (is_dir(UPLOAD_PATH)) {
                    addDirToZip($zip, UPLOAD_PATH, 'uploads');
                }
                $zip->close();
                $finalSize = formatBytes(filesize($finalPath));
            }

            // Record in DB
            $ins = $db->prepare(
                "INSERT INTO backups (user_id, filename, size, type, description) VALUES (?, ?, ?, ?, ?)"
            );
            $ins->execute([$userId, $filename, $finalSize, $type, $description]);
            $newId = $db->lastInsertId();

            logActivity('backup_create', "Backup $type: $filename");
            jsonResponse([
                'success'  => true,
                'message'  => "Backup '$filename' created ($finalSize)",
                'filename' => $filename,
                'id'       => $newId,
            ]);
        }

        // ----------------------------------------------------------------
        case 'delete': {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            $stmt = $db->prepare("SELECT filename FROM backups WHERE id = ?");
            $stmt->execute([$id]);
            $backup = $stmt->fetch();
            if (!$backup) jsonResponse(['error' => 'Backup not found'], 404);

            $filePath = BACKUP_PATH . '/' . basename($backup['filename']);
            if (file_exists($filePath)) {
                if (!unlink($filePath)) {
                    jsonResponse(['error' => 'Failed to delete backup file'], 500);
                }
            }

            $db->prepare("DELETE FROM backups WHERE id = ?")->execute([$id]);
            logActivity('backup_delete', "Deleted backup: " . $backup['filename']);
            jsonResponse(['success' => true, 'message' => 'Backup deleted']);
        }

        // ----------------------------------------------------------------
        case 'download': {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Invalid ID'], 400);

            $stmt = $db->prepare("SELECT filename FROM backups WHERE id = ?");
            $stmt->execute([$id]);
            $backup = $stmt->fetch();
            if (!$backup) jsonResponse(['error' => 'Backup not found'], 404);

            $filePath = BACKUP_PATH . '/' . basename($backup['filename']);
            if (!file_exists($filePath)) {
                jsonResponse(['error' => 'Backup file not found on disk'], 404);
            }

            $filename = basename($filePath);
            $ext      = pathinfo($filename, PATHINFO_EXTENSION);
            $mime     = ($ext === 'sql') ? 'application/sql' : 'application/zip';

            header('Content-Description: File Transfer');
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . addslashes($filename) . '"');
            header('Content-Length: ' . filesize($filePath));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            ob_clean(); flush();
            readfile($filePath);
            exit;
        }

        // ----------------------------------------------------------------
        default:
            jsonResponse(['error' => 'Unknown action: ' . htmlspecialchars($action)], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
