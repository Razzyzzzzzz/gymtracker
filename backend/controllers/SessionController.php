<?php
// One endpoint saves a finished session; the app also uses it to sync sessions logged offline (idempotent via client_uuid).
function ss_store() {
  $u = auth_user(); $b = body(); $pdo = db();
  if (!empty($b['client_uuid']) && ($d = q('SELECT id FROM workout_sessions WHERE user_id=? AND client_uuid=?', [$u, $b['client_uuid']])->fetch())) out(['id' => $d['id'], 'duplicate' => true]);
  $start = strtotime($b['started_at'] ?? '') ?: time(); $end = strtotime($b['finished_at'] ?? '') ?: time();
  $pdo->beginTransaction();
  $rid = !empty($b['routine_id']) && q('SELECT id FROM workout_routines WHERE id=? AND user_id=?', [(int)$b['routine_id'], $u])->fetch() ? (int)$b['routine_id'] : null;
  q('INSERT INTO workout_sessions(user_id,routine_id,client_uuid,name,started_at,finished_at,duration_sec,notes) VALUES(?,?,?,?,?,?,?,?)',
    [$u, $rid, $b['client_uuid'] ?? null, clean($b['name'] ?? 'Workout', 120), date('Y-m-d H:i:s', $start), date('Y-m-d H:i:s', $end), max(0, $end - $start), clean($b['notes'] ?? '', 1000)]);
  $sid = (int)$pdo->lastInsertId(); $volume = 0; $prs = [];
  foreach (array_values($b['exercises'] ?? []) as $i => $e) {
    $eid = (int)$e['exercise_id'];
    if (!q('SELECT id FROM exercises WHERE id=? AND (user_id IS NULL OR user_id=?)', [$eid, $u])->fetch()) continue;
    q('INSERT INTO workout_session_exercises(session_id,exercise_id,position) VALUES(?,?,?)', [$sid, $eid, $i]); $seid = (int)$pdo->lastInsertId();
    $best = null;
    foreach (array_values($e['sets'] ?? []) as $n => $s) {
      $reps = max(0, min(999, (int)$s['reps'])); $w = max(0, min(9999, (float)$s['weight_kg'])); $done = !empty($s['completed']) ? 1 : 0;
      q('INSERT INTO workout_sets(session_exercise_id,set_number,reps,weight_kg,rest_sec,completed) VALUES(?,?,?,?,?,?)', [$seid, $n + 1, $reps, $w, max(0, min(3600, (int)($s['rest_sec'] ?? 60))), $done]);
      if ($done) { $volume += $reps * $w; if ($w > 0 && (!$best || $w > $best['w'] || ($w == $best['w'] && $reps > $best['r']))) $best = ['w' => $w, 'r' => $reps]; }
    }
    if ($best) {
      $old = q('SELECT weight_kg,reps FROM personal_records WHERE user_id=? AND exercise_id=?', [$u, $eid])->fetch();
      if (!$old || $best['w'] > $old['weight_kg'] || ($best['w'] == $old['weight_kg'] && $best['r'] > $old['reps'])) {
        q('INSERT INTO personal_records(user_id,exercise_id,weight_kg,reps,previous_weight_kg,achieved_on,session_id) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE previous_weight_kg=weight_kg,weight_kg=VALUES(weight_kg),reps=VALUES(reps),achieved_on=VALUES(achieved_on),session_id=VALUES(session_id)',
          [$u, $eid, $best['w'], $best['r'], null, date('Y-m-d', $end), $sid]);
        $prs[] = ['exercise_id' => $eid, 'weight_kg' => $best['w'], 'reps' => $best['r']];
      }
    }
  }
  $total = (int)q('SELECT COUNT(*) FROM workout_sessions WHERE user_id=?', [$u])->fetchColumn();
  foreach ([1 => 'first_workout', 10 => 'ten_workouts', 50 => 'fifty_workouts'] as $n => $code) if ($total >= $n) q('INSERT IGNORE INTO achievements(user_id,code) VALUES(?,?)', [$u, $code]);
  if ($prs) q('INSERT IGNORE INTO achievements(user_id,code) VALUES(?,?)', [$u, 'first_pr']);
  $pdo->commit();
  out(['id' => $sid, 'volume_kg' => $volume, 'new_prs' => $prs, 'duration_sec' => max(0, $end - $start)], 201);
}
function ss_index() {
  $u = auth_user();
  out(q('SELECT s.id,s.name,s.started_at,s.duration_sec,COALESCE(SUM(IF(w.completed,w.reps*w.weight_kg,0)),0) volume_kg FROM workout_sessions s LEFT JOIN workout_session_exercises se ON se.session_id=s.id LEFT JOIN workout_sets w ON w.session_exercise_id=se.id WHERE s.user_id=? GROUP BY s.id ORDER BY s.started_at DESC LIMIT 100', [$u])->fetchAll());
}
function ss_show($id) {
  $u = auth_user(); $s = q('SELECT * FROM workout_sessions WHERE id=? AND user_id=?', [$id, $u])->fetch(); if (!$s) fail('Not found', 404);
  $s['exercises'] = q('SELECT se.id,e.name,e.muscle_group FROM workout_session_exercises se JOIN exercises e ON e.id=se.exercise_id WHERE se.session_id=? ORDER BY se.position', [$id])->fetchAll();
  foreach ($s['exercises'] as &$e) $e['sets'] = q('SELECT set_number,reps,weight_kg,rest_sec,completed FROM workout_sets WHERE session_exercise_id=? ORDER BY set_number', [$e['id']])->fetchAll();
  out($s);
}
function ss_destroy($id) { $u = auth_user(); q('DELETE FROM workout_sessions WHERE id=? AND user_id=?', [$id, $u])->rowCount() ? out(['ok' => true]) : fail('Not found', 404); }
