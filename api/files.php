<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();

/**
 * Return a FontAwesome icon class based on file extension.
 */
function getFileIcon(string $ext): string {
    $map = [
        // Images
        'jpg' => 'fa-file-image', 'jpeg' => 'fa-file-image', 'png' => 'fa-file-image',
        'gif' => 'fa-file-image', 'svg' => 'fa-file-image', 'webp' => 'fa-file-image',
        'bmp' => 'fa-file-image', 'ico' => 'fa-file-image',
        // Video
        'mp4' => 'fa-file-video', 'avi' => 'fa-file-video', 'mov' => 'fa-file-video',
        'mkv' => 'fa-file-video', 'wmv' => 'fa-file-video', 'flv' => 'fa-file-video',
        // Audio
        'mp3' => 'fa-file-audio', 'wav' => 'fa-file-audio', 'ogg' => 'fa-file-audio',
        'flac' => 'fa-file-audio', 'aac' => 'fa-file-audio',
        // Archives
        'zip' => 'fa-file-archive', 'tar' => 'fa-file-archive', 'gz' => 'fa-file-archive',
        'bz2' => 'fa-file-archive', 'rar' => 'fa-file-archive', '7z' => 'fa-file-archive',
        // Documents
        'pdf' => 'fa-file-pdf', 'doc' => 'fa-file-word', 'docx' => 'fa-file-word',
        'xls' => 'fa-file-excel', 'xlsx' => 'fa-file-excel', 'csv' => 'fa-file-csv',
        'ppt' => 'fa-file-powerpoint', 'pptx' => 'fa-file-powerpoint',
        // Code / Text
        'php' => 'fa-file-code', 'js' => 'fa-file-code', 'ts' => 'fa-file-code',
        'html' => 'fa-file-code', 'htm' => 'fa-file-code', 'css' => 'fa-file-code',
        'json' => 'fa-file-code', 'xml' => 'fa-file-code', 'sql' => 'fa-file-code',
        'py' => 'fa-file-code', 'rb' => 'fa-file-code', 'sh' => 'fa-file-code',
        'txt' => 'fa-file-alt', 'log' => 'fa-file-alt', 'md' => 'fa-file-alt',
        'env' => 'fa-file-alt', 'ini' => 'fa-file-alt', 'conf' => 'fa-file-alt',
        'yml' => 'fa-file-alt', 'yaml' => 'fa-file-alt',
    ];
    return $map[strtolower($ext)] ?? 'fa-file';
}

/**
 * Validate that $path is inside UPLOAD_PATH. Returns resolved absolute path or false.
 */
function safePath(string $relative): string|false {
    $base = rtrim(UPLOAD_PATH, DIRECTORY_SEPARATOR);
    // Build candidate absolute path
    $candidate = $base . DIRECTORY_SEPARATOR . ltrim($relative, '/\\');
    $real = realpath($candidate);
    $realBase = realpath($base);
    if ($real === false || $realBase === false) {
        // For new paths (mkdir/upload), check parent
        $parent = realpath(dirname($candidate));
        if ($parent === false) return false;
        if (strpos($parent . DIRECTORY_SEPARATOR, $realBase . DIRECTORY_SEPARATOR) !== 0) return false;
        return $candidate; // Not yet existing path, but parent validated
    }
    if (strpos($real . DIRECTORY_SEPARATOR, $realBase . DIRECTORY_SEPARATOR) !== 0 && $real !== $realBase) {
        return false;
    }
    return $real;
}

/**
 * Validate that an ABSOLUTE path is within UPLOAD_PATH.
 */
function safeAbsPath(string $absPath): string|false {
    $realBase = realpath(UPLOAD_PATH);
    $real = realpath($absPath);
    if ($real === false || $realBase === false) return false;
    if ($real === $realBase) return $real;
    if (strpos($real . DIRECTORY_SEPARATOR, $realBase . DIRECTORY_SEPARATOR) !== 0) return false;
    return $real;
}

/**
 * Recursively delete a directory.
 */
function rrmdir(string $dir): bool {
    if (!is_dir($dir)) return false;
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $item->isDir() ? rmdir($item->getRealPath()) : unlink($item->getRealPath());
    }
    return rmdir($dir);
}

/**
 * Is this extension a text file we can read/write?
 */
function isTextExtension(string $ext): bool {
    $text = ['txt','log','md','php','js','ts','html','htm','css','json','xml','sql',
             'py','rb','sh','env','ini','conf','yml','yaml','htaccess','gitignore',
             'csv','bat','cmd','ps1','twig','blade','vue','jsx','tsx','scss','less',
             'go','rs','java','c','cpp','h','hpp','cs','vb','kt','swift'];
    return in_array(strtolower($ext), $text, true);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Try JSON body
if (empty($action)) {
    $json = json_decode(file_get_contents('php://input'), true);
    if ($json) $action = $json['action'] ?? '';
}

try {
    switch ($action) {

        // ----------------------------------------------------------------
        case 'list': {
            $relDir = $_GET['dir'] ?? '';
            if ($relDir === '' || $relDir === '/') {
                $absDir = realpath(UPLOAD_PATH);
            } else {
                $absDir = safePath($relDir);
            }
            if ($absDir === false || !is_dir($absDir)) {
                jsonResponse(['error' => 'Invalid or non-existent directory'], 400);
            }

            $dirs  = [];
            $files = [];
            $items = scandir($absDir);
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') continue;
                $full = $absDir . DIRECTORY_SEPARATOR . $item;
                // Build relative path from UPLOAD_PATH
                $relPath = str_replace(realpath(UPLOAD_PATH), '', $full);
                $relPath = str_replace('\\', '/', $relPath);
                $relPath = ltrim($relPath, '/');
                $mtime = filemtime($full);
                if (is_dir($full)) {
                    $dirs[] = [
                        'name'     => $item,
                        'path'     => $relPath,
                        'modified' => date('Y-m-d H:i:s', $mtime),
                        'size'     => 0,
                    ];
                } else {
                    $ext = pathinfo($item, PATHINFO_EXTENSION);
                    $files[] = [
                        'name'      => $item,
                        'path'      => $relPath,
                        'size'      => filesize($full),
                        'modified'  => date('Y-m-d H:i:s', $mtime),
                        'extension' => strtolower($ext),
                        'icon'      => getFileIcon($ext),
                    ];
                }
            }
            jsonResponse(['dirs' => $dirs, 'files' => $files]);
        }

        // ----------------------------------------------------------------
        case 'upload': {
            if (empty($_FILES['files'])) {
                jsonResponse(['error' => 'No files received'], 400);
            }
            $relDir = $_POST['dir'] ?? '';
            if ($relDir === '' || $relDir === '/') {
                $destDir = realpath(UPLOAD_PATH);
            } else {
                $destDir = safePath($relDir);
            }
            if ($destDir === false || !is_dir($destDir)) {
                jsonResponse(['error' => 'Invalid destination directory'], 400);
            }

            $uploaded = [];
            $errors   = [];
            $fileList = $_FILES['files'];
            // Normalize to array
            $count = is_array($fileList['name']) ? count($fileList['name']) : 1;
            for ($i = 0; $i < $count; $i++) {
                $name  = is_array($fileList['name'])  ? $fileList['name'][$i]  : $fileList['name'];
                $tmp   = is_array($fileList['tmp_name']) ? $fileList['tmp_name'][$i] : $fileList['tmp_name'];
                $error = is_array($fileList['error']) ? $fileList['error'][$i] : $fileList['error'];

                if ($error !== UPLOAD_ERR_OK) { $errors[] = $name; continue; }

                // Sanitize filename
                $safeName = basename($name);
                $safeName = preg_replace('/[^a-zA-Z0-9_.\-]/', '_', $safeName);
                $dest = $destDir . DIRECTORY_SEPARATOR . $safeName;
                if (move_uploaded_file($tmp, $dest)) {
                    $uploaded[] = $safeName;
                } else {
                    $errors[] = $name;
                }
            }
            logActivity('file_upload', 'Uploaded: ' . implode(', ', $uploaded));
            jsonResponse(['success' => empty($errors), 'uploaded' => $uploaded, 'errors' => $errors]);
        }

        // ----------------------------------------------------------------
        case 'mkdir': {
            $name   = trim($_POST['name'] ?? '');
            $relDir = $_POST['dir'] ?? '';

            if ($name === '') jsonResponse(['error' => 'Directory name required'], 400);
            // Sanitize dir name: allow alphanumeric, dash, underscore, dot
            if (!preg_match('/^[a-zA-Z0-9_.\-]+$/', $name)) {
                jsonResponse(['error' => 'Invalid directory name'], 400);
            }

            if ($relDir === '' || $relDir === '/') {
                $parentDir = realpath(UPLOAD_PATH);
            } else {
                $parentDir = safePath($relDir);
            }
            if ($parentDir === false || !is_dir($parentDir)) {
                jsonResponse(['error' => 'Invalid parent directory'], 400);
            }

            $newDir = $parentDir . DIRECTORY_SEPARATOR . $name;
            if (file_exists($newDir)) {
                jsonResponse(['error' => 'Directory already exists'], 400);
            }
            if (!mkdir($newDir, 0755, true)) {
                jsonResponse(['error' => 'Failed to create directory'], 500);
            }
            logActivity('mkdir', $newDir);
            jsonResponse(['success' => true, 'message' => "Directory '$name' created"]);
        }

        // ----------------------------------------------------------------
        case 'delete': {
            $relPath = $_POST['path'] ?? '';
            if ($relPath === '') jsonResponse(['error' => 'Path required'], 400);

            $absPath = safePath($relPath);
            // Also try treating as already-absolute relative to UPLOAD_PATH
            if ($absPath === false) {
                $absPath = safeAbsPath(UPLOAD_PATH . '/' . ltrim($relPath, '/'));
            }
            if ($absPath === false) jsonResponse(['error' => 'Invalid path'], 400);
            if (!file_exists($absPath)) jsonResponse(['error' => 'File not found'], 404);

            if (is_dir($absPath)) {
                $ok = rrmdir($absPath);
            } else {
                $ok = unlink($absPath);
            }
            if (!$ok) jsonResponse(['error' => 'Delete failed'], 500);
            logActivity('delete', $absPath);
            jsonResponse(['success' => true, 'message' => 'Deleted successfully']);
        }

        // ----------------------------------------------------------------
        case 'rename': {
            $relPath = $_POST['path']    ?? '';
            $newName = trim($_POST['newname'] ?? '');

            if ($relPath === '' || $newName === '') {
                jsonResponse(['error' => 'Path and new name required'], 400);
            }
            if (!preg_match('/^[a-zA-Z0-9_.\- ]+$/', $newName)) {
                jsonResponse(['error' => 'Invalid new name'], 400);
            }

            $absPath = safePath($relPath);
            if ($absPath === false || !file_exists($absPath)) {
                jsonResponse(['error' => 'File not found'], 404);
            }

            $newPath = dirname($absPath) . DIRECTORY_SEPARATOR . $newName;
            // Validate new path is still inside UPLOAD_PATH
            if (safeAbsPath(dirname($absPath)) === false) {
                jsonResponse(['error' => 'Invalid destination'], 400);
            }
            if (file_exists($newPath)) {
                jsonResponse(['error' => 'A file or folder with that name already exists'], 400);
            }
            if (!rename($absPath, $newPath)) {
                jsonResponse(['error' => 'Rename failed'], 500);
            }
            logActivity('rename', "$absPath -> $newPath");
            jsonResponse(['success' => true, 'message' => 'Renamed successfully']);
        }

        // ----------------------------------------------------------------
        case 'read': {
            $relPath = $_GET['path'] ?? '';
            if ($relPath === '') jsonResponse(['error' => 'Path required'], 400);

            $absPath = safePath($relPath);
            if ($absPath === false || !is_file($absPath)) {
                jsonResponse(['error' => 'File not found'], 404);
            }

            $ext = pathinfo($absPath, PATHINFO_EXTENSION);
            if (!isTextExtension($ext)) {
                jsonResponse(['error' => 'Only text files can be read'], 400);
            }

            $size = filesize($absPath);
            if ($size > 500 * 1024) {
                jsonResponse(['error' => 'File too large (max 500KB)'], 400);
            }

            $content = file_get_contents($absPath);
            if ($content === false) jsonResponse(['error' => 'Could not read file'], 500);

            jsonResponse(['success' => true, 'content' => $content, 'name' => basename($absPath)]);
        }

        // ----------------------------------------------------------------
        case 'write': {
            $relPath = $_POST['path']    ?? '';
            $content = $_POST['content'] ?? '';

            if ($relPath === '') jsonResponse(['error' => 'Path required'], 400);

            $absPath = safePath($relPath);
            if ($absPath === false) jsonResponse(['error' => 'Invalid path'], 400);

            // If file exists it must be inside UPLOAD_PATH; if new, parent must be
            if (file_exists($absPath) && !is_file($absPath)) {
                jsonResponse(['error' => 'Path is a directory'], 400);
            }

            $ext = pathinfo($absPath, PATHINFO_EXTENSION);
            if (file_exists($absPath) && !isTextExtension($ext)) {
                jsonResponse(['error' => 'Only text files can be written'], 400);
            }

            $bytes = file_put_contents($absPath, $content);
            if ($bytes === false) jsonResponse(['error' => 'Could not write file'], 500);

            logActivity('file_write', $absPath);
            jsonResponse(['success' => true, 'message' => 'File saved successfully']);
        }

        // ----------------------------------------------------------------
        case 'download': {
            $relPath = $_GET['path'] ?? '';
            if ($relPath === '') jsonResponse(['error' => 'Path required'], 400);

            $absPath = safePath($relPath);
            if ($absPath === false || !is_file($absPath)) {
                jsonResponse(['error' => 'File not found'], 404);
            }

            $filename = basename($absPath);
            $mime     = mime_content_type($absPath) ?: 'application/octet-stream';

            header('Content-Description: File Transfer');
            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . addslashes($filename) . '"');
            header('Content-Length: ' . filesize($absPath));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            ob_clean();
            flush();
            readfile($absPath);
            exit;
        }

        // ----------------------------------------------------------------
        default:
            jsonResponse(['error' => 'Unknown action: ' . htmlspecialchars($action)], 400);
    }
} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
