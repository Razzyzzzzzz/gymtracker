<?php
function auth_user(): int {
  $a = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
  if (!preg_match('/Bearer (\S+)/', $a, $m)) fail('Unauthorized', 401);
  $x = explode('.', $m[1]);
  if (count($x) !== 3 || !hash_equals(b64(hash_hmac('sha256', "$x[0].$x[1]", SECRET, true)), $x[2])) fail('Unauthorized', 401);
  $p = json_decode(base64_decode(strtr($x[1], '-_', '+/')), true);
  if (($p['exp'] ?? 0) < time()) fail('Session expired', 401);
  return (int)$p['sub'];
}
