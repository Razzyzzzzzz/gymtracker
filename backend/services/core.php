<?php
function db(): PDO {
  static $p;
  return $p ??= new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
}
function out($d, int $c = 200) { http_response_code($c); echo json_encode($d); exit; }
function fail(string $m, int $c = 400) { out(['error' => $m], $c); }
function body(): array { return json_decode(file_get_contents('php://input'), true) ?: []; }
function clean($v, int $max = 255): string { return mb_substr(trim(strip_tags((string)$v)), 0, $max); }
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function b64($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function jwt_make(int $uid): string {
  $h = b64('{"alg":"HS256","typ":"JWT"}'); $p = b64(json_encode(['sub' => $uid, 'exp' => time() + 2592000]));
  return "$h.$p." . b64(hash_hmac('sha256', "$h.$p", SECRET, true));
}
