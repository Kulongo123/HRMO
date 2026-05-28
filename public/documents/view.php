<?php
require_once dirname(dirname(__DIR__)) . '/app/bootstrap.php';
Middleware::requireAuth();

$id  = (int) ($_GET['id'] ?? 0);
$doc = DocumentService::findById($id);
if (!$doc) abort(404, 'Document not found.');

// Resolve real path and guard against path traversal
$realPath     = realpath($doc['file_path']);
$uploadRoot   = realpath(UPLOAD_PATH);

if (!$realPath || !$uploadRoot || !str_starts_with($realPath, $uploadRoot)) {
    abort(403, 'Access denied.');
}
if (!is_file($realPath)) {
    abort(404, 'File not found on server.');
}

// Stream the file
$mime = $doc['mime_type'];

header('Content-Type: '        . $mime);
header('Content-Length: '      . filesize($realPath));
header('Content-Disposition: inline; filename="' . addslashes($doc['file_name']) . '"');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

readfile($realPath);
exit;
