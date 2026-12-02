<?php
declare(strict_types=1);
require __DIR__ . '/config/config.php';
foreach (['services/core', 'middleware/auth', 'controllers/AuthController', 'controllers/ExerciseController', 'controllers/RoutineController', 'controllers/SessionController', 'controllers/StatsController'] as $f) require __DIR__ . "/$f.php";
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
// TEMPORARY DEBUG: shows the real error. Change back to 'Server error' once everything works.
set_exception_handler(fn(Throwable $e) => fail($e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')', 500));
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = rtrim(substr($uri, (strpos($uri, '/api') ?: -4) + 4), '/') ?: '/';
foreach (require __DIR__ . '/routes/api.php' as $r) {
  $re = '#^' . preg_replace('#\{id\}#', '(\d+)', $r[1]) . '$#';
  if ($r[0] === $_SERVER['REQUEST_METHOD'] && preg_match($re, $path, $m)) { array_shift($m); ($r[2])(...array_map('intval', $m)); exit; }
}
fail('Not found', 404);