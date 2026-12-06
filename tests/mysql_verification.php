<?php
// Backward-compatible test entry point. All mutations target a random test
// database; the installed application database and user accounts are untouched.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/mysql_persistence.php';
