<?php
require_once __DIR__ . '/includes/common.php';

rate_limit_or_block();
require_api_key();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$project = sanitize_slug($_POST['project'] ?? '');
$type    = sanitize_slug($_POST['type'] ?? '');

if (!$project || !$type) {
  json_response(['success' => false, 'message' => 'project and type are required'], 400);
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
  json_response(['success' => false, 'message' => 'file is required'], 400);
}

$tmp  = $_FILES['file']['tmp_name'];
$size = (int)($_FILES['file']['size'] ?? 0);
$orig = (string)($_FILES['file']['name'] ?? 'file');

if ($size <= 0 || $size > MAX_FILE_SIZE) {
  json_response(['success' => false, 'message' => 'Invalid file size'], 400);
}

$ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
  json_response(['success' => false, 'message' => 'Extension not allowed'], 400);
}

if (!validate_upload_mime($tmp, $ext)) {
  json_response(['success' => false, 'message' => 'MIME type not allowed'], 400);
}

$destDir = STORAGE_ROOT . "/{$project}/{$type}";
ensure_dir($destDir);

$baseName = pathinfo($orig, PATHINFO_FILENAME);
$baseName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $baseName);
$baseName = trim($baseName, '._-');
if ($baseName === '') $baseName = 'file';

$filename = "{$baseName}.{$ext}";
$counter = 1;
while (file_exists($destDir . "/" . $filename)) {
  $filename = "{$baseName}_{$counter}.{$ext}";
  $counter++;
}

$destPath = $destDir . "/" . $filename;
if (!move_uploaded_file($tmp, $destPath)) {
  json_response(['success' => false, 'message' => 'Upload failed'], 500);
}

$url = storage_public_url($project, $type, $filename);
log_action('upload', ['project' => $project, 'type' => $type, 'filename' => $filename, 'size' => $size]);

json_response([
  'success' => true,
  'url' => $url,
  'filename' => $filename,
  'project' => $project,
  'type' => $type
]);
