<?php
// config.php

// IMPORTANT: Change these values before deploying.
define('API_KEY', 'CHANGE_ME_TO_A_LONG_RANDOM_KEY');

// Set DASHBOARD_PASSWORD_HASH by running once on your local machine:
// php -r "echo password_hash('YourPasswordHere', PASSWORD_DEFAULT), PHP_EOL;"
define('DASHBOARD_PASSWORD_HASH', '$2y$10$REPLACE_WITH_PASSWORD_HASH');

// Defaults
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB default

define('ALLOWED_EXTENSIONS', [
  'jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'
]);

// Extension -> allowed MIME(s)
define('ALLOWED_MIME_MAP', [
  'jpg'  => ['image/jpeg'],
  'jpeg' => ['image/jpeg'],
  'png'  => ['image/png'],
  'pdf'  => ['application/pdf'],
  'doc'  => ['application/msword', 'application/vnd.ms-office'],
  'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
]);

// Paths
define('STORAGE_ROOT', __DIR__ . '/storage');
define('LOG_DIR', __DIR__ . '/logs');
define('ACTIVITY_LOG', LOG_DIR . '/activity.log');

// Rate limit
define('RATE_LIMIT_PER_MINUTE', 20);
