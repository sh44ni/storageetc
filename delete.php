<?php
require_once __DIR__ . '/includes/common.php';

rate_limit_or_block();
require_api_key();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$filepath = (string)($_POST['filepath'] ?? '');
$filepath = trim($filepath);

if ($filepath === '') {
  json_response(['success' => false, 'message' => 'filepath is required'], 400);
}

if (preg_match('#/storage/(.+)$#', $filepath, $m)) {
  $filepath = $m[1];
}

$filepath = ltrim($filepath, '/');
if (strpos($filepath, '..') !== false) {
  json_response(['success' => false, 'message' => 'Invalid path'], 400);
}

$target = safe_join_storage_path($filepath);

if (!is_file($target)) {
  json_response(['success' => false, 'message' => 'File not found'], 404);
}

if (!@unlink($target)) {
  json_response(['success' => false, 'message' => 'Delete failed'], 500);
}

log_action('delete', ['filepath' => $filepath]);
json_response(['success' => true, 'message' => 'Deleted']);
