<?php
require_once __DIR__ . '/includes/common.php';

rate_limit_or_block();
require_api_key();

ensure_dir(STORAGE_ROOT);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  $projects = [];
  foreach (glob(STORAGE_ROOT . '/*', GLOB_ONLYDIR) as $dir) {
    $projects[] = basename($dir);
  }
  sort($projects);
  json_response(['success' => true, 'projects' => $projects]);
}

if ($method === 'POST') {
  $project = sanitize_slug($_POST['project'] ?? '');
  if (!$project) {
    json_response(['success' => false, 'message' => 'project is required'], 400);
  }

  $types = $_POST['types'] ?? [];
  if (!is_array($types)) $types = [];

  $projDir = STORAGE_ROOT . "/{$project}";
  ensure_dir($projDir);

  if (count($types) === 0) {
    $types = ['pdfs', 'jpgs'];
  }

  $created = [];
  foreach ($types as $t) {
    $t = sanitize_slug((string)$t);
    if (!$t) continue;
    $typeDir = $projDir . "/{$t}";
    ensure_dir($typeDir);
    $created[] = $t;
  }

  log_action('project_create', ['project' => $project, 'types' => $created]);
  json_response(['success' => true, 'project' => $project, 'types' => $created]);
}

if ($method === 'DELETE') {
  parse_str($_SERVER['QUERY_STRING'] ?? '', $qs);
  $project = sanitize_slug($qs['project'] ?? '');

  if (!$project) {
    json_response(['success' => false, 'message' => 'project is required'], 400);
  }

  $projDir = STORAGE_ROOT . "/{$project}";
  if (!is_dir($projDir)) {
    json_response(['success' => false, 'message' => 'Project not found'], 404);
  }

  $it = new RecursiveDirectoryIterator($projDir, RecursiveDirectoryIterator::SKIP_DOTS);
  $files = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
  foreach ($files as $file) {
    if ($file->isDir()) {
      @rmdir($file->getRealPath());
    } else {
      @unlink($file->getRealPath());
    }
  }
  @rmdir($projDir);

  log_action('project_delete', ['project' => $project]);
  json_response(['success' => true, 'message' => 'Project deleted']);
}

json_response(['success' => false, 'message' => 'Method not allowed'], 405);
