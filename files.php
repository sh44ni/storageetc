<?php
require_once __DIR__ . '/includes/common.php';

rate_limit_or_block();
require_api_key();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

$tree = list_storage_tree();
json_response(['success' => true, 'data' => $tree]);
