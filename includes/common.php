<?php
// includes/common.php
require_once __DIR__ . '/../config.php';

function json_response($arr, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($arr, JSON_UNESCAPED_SLASHES);
  exit;
}

function get_client_ip(): string {
  return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

function log_action(string $action, array $meta = []): void {
  if (!is_dir(LOG_DIR)) @mkdir(LOG_DIR, 0775, true);
  $ip = get_client_ip();
  $ts = date('c');
  $line = [
    'time' => $ts,
    'ip' => $ip,
    'action' => $action,
    'meta' => $meta,
  ];
  @file_put_contents(ACTIVITY_LOG, json_encode($line, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function require_api_key(): void {
  $provided = $_SERVER['HTTP_X_API_KEY'] ?? '';
  if (!$provided || !hash_equals(API_KEY, $provided)) {
    log_action('api_denied', ['reason' => 'bad_api_key']);
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
  }
}

function rate_limit_or_block(): void {
  if (!is_dir(LOG_DIR)) @mkdir(LOG_DIR, 0775, true);

  $ip = preg_replace('/[^0-9a-fA-F:\.]/', '_', get_client_ip());
  $bucket = date('YmdHi'); // minute bucket
  $file = LOG_DIR . "/ratelimit_{$ip}_{$bucket}.txt";

  $count = 0;
  if (is_file($file)) {
    $count = (int)@file_get_contents($file);
  }
  $count++;
  @file_put_contents($file, (string)$count, LOCK_EX);

  if (mt_rand(1, 50) === 25) {
    foreach (glob(LOG_DIR . "/ratelimit_{$ip}_*.txt") as $f) {
      if (basename($f) !== basename($file)) @unlink($f);
    }
  }

  if ($count > RATE_LIMIT_PER_MINUTE) {
    log_action('rate_limited', ['count' => $count]);
    json_response(['success' => false, 'message' => 'Rate limit exceeded'], 429);
  }
}

function sanitize_slug(string $s): string {
  $s = trim($s);
  $s = preg_replace('/[^a-zA-Z0-9_-]/', '', $s);
  return $s ?: '';
}

function ensure_dir(string $path): void {
  if (!is_dir($path)) {
    @mkdir($path, 0775, true);
  }
}

function base_url(): string {
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  $scheme = $https ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

  $script = $_SERVER['SCRIPT_NAME'] ?? '';
  $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
  return $scheme . '://' . $host . ($dir === '' ? '' : $dir);
}

function storage_public_url(string $project, string $type, string $filename): string {
  return base_url() . "/storage/{$project}/{$type}/" . rawurlencode($filename);
}

function validate_upload_mime(string $tmpPath, string $ext): bool {
  $ext = strtolower($ext);
  $allowed = ALLOWED_MIME_MAP[$ext] ?? null;
  if (!$allowed) return false;

  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($tmpPath) ?: '';
  return in_array($mime, $allowed, true);
}

function safe_join_storage_path(string $relative): string {
  $full = realpath(STORAGE_ROOT) ?: STORAGE_ROOT;
  $target = STORAGE_ROOT . '/' . ltrim($relative, '/');

  $targetDir = dirname($target);
  if (!is_dir($targetDir)) return $target;

  $realTargetDir = realpath($targetDir);
  if ($realTargetDir === false) return $target;

  if (strpos($realTargetDir, $full) !== 0) {
    json_response(['success' => false, 'message' => 'Invalid path'], 400);
  }
  return $target;
}

function list_storage_tree(): array {
  $root = STORAGE_ROOT;
  ensure_dir($root);

  $projects = [];
  $base = base_url();

  foreach (glob($root . '/*', GLOB_ONLYDIR) as $projDir) {
    $project = basename($projDir);
    $types = [];

    foreach (glob($projDir . '/*', GLOB_ONLYDIR) as $typeDir) {
      $type = basename($typeDir);
      $files = [];

      foreach (glob($typeDir . '/*') as $filePath) {
        if (!is_file($filePath)) continue;
        $name = basename($filePath);
        $size = filesize($filePath) ?: 0;
        $date = date('c', filemtime($filePath) ?: time());
        $full_url = $base . "/storage/{$project}/{$type}/" . rawurlencode($name);

        $files[] = [
          'name' => $name,
          'size' => $size,
          'date' => $date,
          'full_url' => $full_url
        ];
      }

      usort($files, fn($a, $b) => strcmp($b['date'], $a['date']));
      $types[$type] = $files;
    }

    $projects[$project] = $types;
  }

  ksort($projects);
  return $projects;
}
