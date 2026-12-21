<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
checkLogin();
$currentUser = getCurrentUser();

$pageTitle = 'File Manager';

// Security: validate dir is within UPLOAD_PATH
$uploadPath = realpath(UPLOAD_PATH);
$requestedDir = isset($_GET['dir']) ? $_GET['dir'] : $uploadPath;
$currentDir = realpath($requestedDir);

// Security check
if ($currentDir === false || strpos($currentDir, $uploadPath) !== 0) {
    $currentDir = $uploadPath;
}

// Build breadcrumb segments
$relative = ltrim(str_replace($uploadPath, '', $currentDir), DIRECTORY_SEPARATOR);
$segments = $relative ? explode(DIRECTORY_SEPARATOR, $relative) : [];

// Scan directory
$items = [];
if (is_dir($currentDir)) {
    $rawItems = array_diff(scandir($currentDir), ['.', '..']);
    foreach ($rawItems as $item) {
        $fullPath = $currentDir . DIRECTORY_SEPARATOR . $item;
        $isDir    = is_dir($fullPath);
        $items[]  = [
            'name'     => $item,
            'path'     => $fullPath,
            'is_dir'   => $isDir,
            'size'     => $isDir ? 0 : filesize($fullPath),
            'modified' => date('Y-m-d H:i', filemtime($fullPath)),
            'ext'      => $isDir ? '' : strtolower(pathinfo($item, PATHINFO_EXTENSION)),
        ];
    }
}

$folders = array_filter($items, fn($i) => $i['is_dir']);
$files   = array_filter($items, fn($i) => !$i['is_dir']);

// Helper: get FontAwesome icon class by extension
function fileIcon(string $ext): string {
    $map = [
        'jpg' => 'fa-file-image', 'jpeg' => 'fa-file-image', 'png' => 'fa-file-image',
        'gif' => 'fa-file-image', 'svg' => 'fa-file-image', 'webp' => 'fa-file-image',
        'pdf' => 'fa-file-pdf',
        'zip' => 'fa-file-archive', 'rar' => 'fa-file-archive', 'gz' => 'fa-file-archive', 'tar' => 'fa-file-archive',
        'php' => 'fa-file-code', 'html' => 'fa-file-code', 'htm' => 'fa-file-code',
        'css' => 'fa-file-code', 'js' => 'fa-file-code', 'json' => 'fa-file-code',
        'xml' => 'fa-file-code', 'py' => 'fa-file-code', 'sh' => 'fa-file-code',
        'txt' => 'fa-file-alt', 'md' => 'fa-file-alt', 'log' => 'fa-file-alt',
        'doc' => 'fa-file-word', 'docx' => 'fa-file-word',
        'xls' => 'fa-file-excel', 'xlsx' => 'fa-file-excel',
        'mp3' => 'fa-file-audio', 'wav' => 'fa-file-audio', 'ogg' => 'fa-file-audio',
        'mp4' => 'fa-file-video', 'avi' => 'fa-file-video', 'mkv' => 'fa-file-video',
    ];
    return $map[$ext] ?? 'fa-file';
}

// Text-editable extensions
$textExts = ['txt', 'php', 'html', 'htm', 'css', 'js', 'json', 'xml', 'md', 'log', 'sh', 'py', 'env', 'ini', 'conf'];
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
    <style>
        .file-row:hover { background: #f8f9fc; cursor: pointer; }
        .folder-card { cursor: pointer; }
        .folder-card:hover { background: #eaf0fb; }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <?php require_once dirname(__DIR__) . '/includes/sidebar.php'; ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php require_once dirname(__DIR__) . '/includes/header.php'; ?>
            <div class="container-fluid">

                <!-- Heading -->
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800"><?= htmlspecialchars($pageTitle) ?></h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 bg-transparent">
                            <li class="breadcrumb-item">
                                <a href="?dir=<?= urlencode($uploadPath) ?>">uploads</a>
                            </li>
                            <?php
                            $cumPath = $uploadPath;
                            foreach ($segments as $i => $seg):
                                $cumPath .= DIRECTORY_SEPARATOR . $seg;
                                $isLast = $i === count($segments) - 1;
                            ?>
                            <li class="breadcrumb-item <?= $isLast ? 'active' : '' ?>">
                                <?php if (!$isLast): ?>
                                    <a href="?dir=<?= urlencode($cumPath) ?>"><?= htmlspecialchars($seg) ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars($seg) ?>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                </div>

                <!-- Toolbar -->
                <div class="mb-3">
                    <?php if ($currentDir !== $uploadPath): ?>
                    <a href="?dir=<?= urlencode(dirname($currentDir)) ?>" class="btn btn-secondary btn-sm mr-1">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <?php endif; ?>
                    <button class="btn btn-primary btn-sm mr-1" data-toggle="modal" data-target="#uploadModal">
                        <i class="fas fa-upload"></i> Upload Files
                    </button>
                    <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#mkdirModal">
                        <i class="fas fa-folder-plus"></i> New Folder
                    </button>
                </div>

                <!-- Folders as Cards -->
                <?php if (!empty($folders)): ?>
                <div class="row mb-4">
                    <?php foreach ($folders as $folder): ?>
                    <div class="col-6 col-sm-4 col-md-3 col-lg-2 mb-3">
                        <div class="card folder-card text-center shadow-sm"
                             onclick="window.location='?dir=<?= urlencode($folder['path']) ?>'">
                            <div class="card-body py-3">
                                <i class="fas fa-folder fa-3x text-warning mb-2"></i>
                                <p class="mb-0 small text-truncate" title="<?= htmlspecialchars($folder['name']) ?>">
                                    <?= htmlspecialchars($folder['name']) ?>
                                </p>
                                <p class="mb-0 text-muted" style="font-size:0.7rem;"><?= $folder['modified'] ?></p>
                            </div>
                            <div class="card-footer py-1 d-flex justify-content-around" onclick="event.stopPropagation();">
                                <button class="btn btn-link btn-sm text-primary p-0"
                                        onclick="openRename('<?= htmlspecialchars($folder['path'], ENT_QUOTES) ?>','<?= htmlspecialchars($folder['name'], ENT_QUOTES) ?>')"
                                        title="Rename"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-link btn-sm text-danger p-0"
                                        onclick="deleteItem('<?= htmlspecialchars($folder['path'], ENT_QUOTES) ?>')"
                                        title="Delete"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Files Table -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Files</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($files)): ?>
                            <p class="text-center text-muted my-4">No files in this directory.</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered dataTable" id="filesTable" width="100%">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Size</th>
                                        <th>Modified</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($files as $f): ?>
                                    <tr class="file-row">
                                        <td>
                                            <i class="fas <?= fileIcon($f['ext']) ?> text-primary mr-2"></i>
                                            <?= htmlspecialchars($f['name']) ?>
                                        </td>
                                        <td><?= formatBytes($f['size']) ?></td>
                                        <td><?= $f['modified'] ?></td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/api/files.php?action=download&path=<?= urlencode($f['path']) ?>"
                                               class="btn btn-sm btn-primary" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                            <?php if (in_array($f['ext'], $textExts) && $f['size'] < 512000): ?>
                                            <button class="btn btn-sm btn-warning"
                                                    onclick="openEdit('<?= htmlspecialchars($f['path'], ENT_QUOTES) ?>','<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>')"
                                                    title="Edit">
                                                <i class="fas fa-code"></i>
                                            </button>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-info"
                                                    onclick="openRename('<?= htmlspecialchars($f['path'], ENT_QUOTES) ?>','<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>')"
                                                    title="Rename">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger"
                                                    onclick="deleteItem('<?= htmlspecialchars($f['path'], ENT_QUOTES) ?>')"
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

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/api/files.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="dir" value="<?= htmlspecialchars($currentDir) ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-upload mr-2"></i>Upload Files</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Select Files</label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" name="files[]" multiple required>
                            <label class="custom-file-label">Choose files...</label>
                        </div>
                    </div>
                    <p class="text-muted small">Uploading to: <code><?= htmlspecialchars($currentDir) ?></code></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-upload mr-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- New Folder Modal -->
<div class="modal fade" id="mkdirModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/api/files.php" method="POST">
                <input type="hidden" name="action" value="mkdir">
                <input type="hidden" name="dir" value="<?= htmlspecialchars($currentDir) ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-folder-plus mr-2"></i>New Folder</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Folder Name</label>
                        <input type="text" name="name" class="form-control" placeholder="my-folder" required pattern="[A-Za-z0-9_\-\.]+">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-folder-plus mr-1"></i>Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Rename Modal -->
<div class="modal fade" id="renameModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/api/files.php" method="POST">
                <input type="hidden" name="action" value="rename">
                <input type="hidden" name="path" id="renamePath">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Rename</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>New Name</label>
                        <input type="text" name="new_name" id="renameInput" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i>Rename</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit File Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form action="<?= BASE_URL ?>/api/files.php" method="POST">
                <input type="hidden" name="action" value="write">
                <input type="hidden" name="path" id="editPath">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-code mr-2"></i>Edit File: <span id="editFilename"></span></h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <textarea name="content" id="editContent" class="form-control" rows="20"
                              style="font-family:monospace;font-size:0.85rem;" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="fas fa-save mr-1"></i>Save</button>
                </div>
            </form>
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
$(document).ready(function() {
    if ($('#filesTable').length) {
        $('#filesTable').DataTable({ pageLength: 25 });
    }
    // Custom file input label
    $('.custom-file-input').on('change', function() {
        var names = Array.from(this.files).map(f => f.name).join(', ');
        $(this).next('.custom-file-label').text(names || 'Choose files...');
    });
});

function openRename(path, name) {
    document.getElementById('renamePath').value = path;
    document.getElementById('renameInput').value = name;
    $('#renameModal').modal('show');
}

function deleteItem(path) {
    if (!confirm('Are you sure you want to delete this item? This cannot be undone.')) return;
    $.ajax({
        url: '<?= BASE_URL ?>/api/files.php',
        method: 'DELETE',
        contentType: 'application/json',
        data: JSON.stringify({ action: 'delete', path: path }),
        success: function(res) {
            var r = typeof res === 'string' ? JSON.parse(res) : res;
            if (r.success) {
                location.reload();
            } else {
                alert('Error: ' + (r.error || 'Delete failed'));
            }
        },
        error: function() { alert('Delete request failed.'); }
    });
}

function openEdit(path, name) {
    document.getElementById('editPath').value = path;
    document.getElementById('editFilename').textContent = name;
    // Load file content via API
    $.get('<?= BASE_URL ?>/api/files.php', { action: 'read', path: path }, function(res) {
        var r = typeof res === 'string' ? JSON.parse(res) : res;
        if (r.content !== undefined) {
            document.getElementById('editContent').value = r.content;
            $('#editModal').modal('show');
        } else {
            alert('Could not load file: ' + (r.error || 'Unknown error'));
        }
    });
}
</script>
</body>
</html>
