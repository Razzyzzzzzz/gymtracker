<?php
function auth_register() {
  $b = body(); $email = strtolower(clean($b['email'] ?? '', 190)); $name = clean($b['name'] ?? '', 100); $pw = (string)($b['password'] ?? '');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || strlen($pw) < 8) fail('Valid name, email and 8+ char password required');
  if (q('SELECT id FROM users WHERE email=?', [$email])->fetch()) fail('Email already registered', 409);
  q('INSERT INTO users(email,password_hash,name) VALUES(?,?,?)', [$email, password_hash($pw, PASSWORD_DEFAULT), $name]);
  $id = (int)db()->lastInsertId(); q('INSERT INTO user_profiles(user_id) VALUES(?)', [$id]);
  out(['token' => jwt_make($id), 'user' => auth_me_data($id)], 201);
}
function auth_login() {
  $b = body(); $u = q('SELECT * FROM users WHERE email=?', [strtolower(clean($b['email'] ?? '', 190))])->fetch();
  if (!$u || !password_verify((string)($b['password'] ?? ''), $u['password_hash'])) fail('Invalid email or password', 401);
  out(['token' => jwt_make((int)$u['id']), 'user' => auth_me_data((int)$u['id'])]);
}
function auth_me_data(int $id): array {
  return q('SELECT u.id,u.email,u.name,p.height_cm,p.birthdate,p.weight_unit,p.length_unit,p.target_weight_kg,p.notifications,p.theme FROM users u LEFT JOIN user_profiles p ON p.user_id=u.id WHERE u.id=?', [$id])->fetch();
}
function auth_me() { out(auth_me_data(auth_user())); }
function auth_update() {
  $u = auth_user(); $b = body();
  if (isset($b['name'])) q('UPDATE users SET name=? WHERE id=?', [clean($b['name'], 100), $u]);
  q('UPDATE user_profiles SET height_cm=?,birthdate=?,weight_unit=?,length_unit=?,target_weight_kg=?,notifications=? WHERE user_id=?', [
    $b['height_cm'] ?: null, $b['birthdate'] ?: null, in_array($b['weight_unit'] ?? 'kg', ['kg', 'lb']) ? $b['weight_unit'] : 'kg',
    in_array($b['length_unit'] ?? 'cm', ['cm', 'in']) ? $b['length_unit'] : 'cm', $b['target_weight_kg'] ?: null, !empty($b['notifications']) ? 1 : 0, $u]);
  out(auth_me_data($u));
}
