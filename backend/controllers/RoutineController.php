<?php
function rt_list(int $u): array {
  $r = q('SELECT * FROM workout_routines WHERE user_id=? ORDER BY created_at DESC', [$u])->fetchAll();
  foreach ($r as &$x) {
    $x['exercises'] = q('SELECT re.exercise_id,re.target_sets,re.target_reps,e.name,e.muscle_group FROM routine_exercises re JOIN exercises e ON e.id=re.exercise_id WHERE re.routine_id=? ORDER BY re.position', [$x['id']])->fetchAll();
    $x['days'] = array_map('intval', q('SELECT weekday FROM workout_schedules WHERE routine_id=? AND user_id=?', [$x['id'], $u])->fetchAll(PDO::FETCH_COLUMN));
  }
  return $r;
}
function rt_index() { out(rt_list(auth_user())); }
function rt_save(int $u, ?int $id) {
  $b = body(); $name = clean($b['name'] ?? '', 120); if ($name === '') fail('Name required');
  db()->beginTransaction();
  if ($id) {
    if (!q('SELECT id FROM workout_routines WHERE id=? AND user_id=?', [$id, $u])->fetch()) { db()->rollBack(); fail('Not found', 404); }
    q('UPDATE workout_routines SET name=?,notes=? WHERE id=?', [$name, clean($b['notes'] ?? '', 1000), $id]); q('DELETE FROM routine_exercises WHERE routine_id=?', [$id]);
  } else { q('INSERT INTO workout_routines(user_id,name,notes) VALUES(?,?,?)', [$u, $name, clean($b['notes'] ?? '', 1000)]); $id = (int)db()->lastInsertId(); }
  foreach (array_values($b['exercises'] ?? []) as $i => $e) {
    if (!q('SELECT id FROM exercises WHERE id=? AND (user_id IS NULL OR user_id=?)', [(int)$e['exercise_id'], $u])->fetch()) continue;
    q('INSERT INTO routine_exercises(routine_id,exercise_id,position,target_sets,target_reps) VALUES(?,?,?,?,?)', [$id, (int)$e['exercise_id'], $i, max(1, min(20, (int)($e['target_sets'] ?? 3))), max(1, min(100, (int)($e['target_reps'] ?? 10)))]);
  }
  q('DELETE FROM workout_schedules WHERE routine_id=? AND user_id=?', [$id, $u]);
  foreach (array_unique($b['days'] ?? []) as $d) if ($d >= 0 && $d <= 6) q('INSERT INTO workout_schedules(user_id,routine_id,weekday) VALUES(?,?,?)', [$u, $id, (int)$d]);
  db()->commit();
  out(array_values(array_filter(rt_list($u), fn($r) => $r['id'] == $id))[0], 201);
}
function rt_store() { rt_save(auth_user(), null); }
function rt_update($id) { rt_save(auth_user(), (int)$id); }
function rt_destroy($id) { $u = auth_user(); q('DELETE FROM workout_routines WHERE id=? AND user_id=?', [$id, $u])->rowCount() ? out(['ok' => true]) : fail('Not found', 404); }
