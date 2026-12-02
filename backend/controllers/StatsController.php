<?php
function st_dashboard() {
  $u = auth_user();
  $total = (int)q('SELECT COUNT(*) FROM workout_sessions WHERE user_id=?', [$u])->fetchColumn();
  $dates = q('SELECT DISTINCT DATE(started_at) d FROM workout_sessions WHERE user_id=? ORDER BY d DESC LIMIT 400', [$u])->fetchAll(PDO::FETCH_COLUMN);
  $streak = 0; $cur = new DateTime('today');
  if ($dates && $dates[0] !== $cur->format('Y-m-d')) $cur->modify('-1 day');
  foreach ($dates as $d) { if ($d === $cur->format('Y-m-d')) { $streak++; $cur->modify('-1 day'); } else break; }
  $cnt = q('SELECT DATE(started_at) d,COUNT(*) c FROM workout_sessions WHERE user_id=? AND started_at>=CURDATE()-INTERVAL 6 DAY GROUP BY d', [$u])->fetchAll(PDO::FETCH_KEY_PAIR);
  $week = []; for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $week[] = ['date' => $d, 'count' => (int)($cnt[$d] ?? 0)]; }
  $w = q('SELECT weight_kg FROM body_measurements WHERE user_id=? AND weight_kg IS NOT NULL ORDER BY measured_on DESC,id DESC LIMIT 1', [$u])->fetchColumn();
  $today = q('SELECT r.id,r.name FROM workout_schedules s JOIN workout_routines r ON r.id=s.routine_id WHERE s.user_id=? AND s.weekday=? LIMIT 1', [$u, (int)date('w')])->fetch() ?: null;
  $recent = q('SELECT s.id,s.name,s.started_at,s.duration_sec,COALESCE(SUM(IF(w.completed,w.reps*w.weight_kg,0)),0) volume_kg FROM workout_sessions s LEFT JOIN workout_session_exercises se ON se.session_id=s.id LEFT JOIN workout_sets w ON w.session_exercise_id=se.id WHERE s.user_id=? GROUP BY s.id ORDER BY s.started_at DESC LIMIT 5', [$u])->fetchAll();
  $goals = q('SELECT * FROM fitness_goals WHERE user_id=? AND completed=0 ORDER BY created_at DESC LIMIT 3', [$u])->fetchAll();
  out(compact('total', 'streak', 'week', 'today', 'recent', 'goals') + ['weight_kg' => $w !== false ? (float)$w : null]);
}
function st_records() { out(q('SELECT p.*,e.name,e.muscle_group FROM personal_records p JOIN exercises e ON e.id=p.exercise_id WHERE p.user_id=? ORDER BY p.weight_kg DESC', [auth_user()])->fetchAll()); }
function st_achievements() { out(q('SELECT code,unlocked_at FROM achievements WHERE user_id=?', [auth_user()])->fetchAll()); }
function ms_index() { out(q('SELECT * FROM body_measurements WHERE user_id=? ORDER BY measured_on DESC,id DESC LIMIT 200', [auth_user()])->fetchAll()); }
function ms_store() {
  $u = auth_user(); $b = body(); $f = fn($k) => isset($b[$k]) && $b[$k] !== '' ? (float)$b[$k] : null;
  q('INSERT INTO body_measurements(user_id,measured_on,weight_kg,chest_cm,waist_cm,arms_cm,thigh_cm) VALUES(?,?,?,?,?,?,?)', [$u, date('Y-m-d', strtotime($b['measured_on'] ?? 'today')), $f('weight_kg'), $f('chest_cm'), $f('waist_cm'), $f('arms_cm'), $f('thigh_cm')]);
  out(['id' => db()->lastInsertId()], 201);
}
function gl_index() { out(q('SELECT * FROM fitness_goals WHERE user_id=? ORDER BY completed,created_at DESC', [auth_user()])->fetchAll()); }
function gl_store() {
  $u = auth_user(); $b = body(); $t = clean($b['title'] ?? '', 150); if ($t === '') fail('Title required');
  q('INSERT INTO fitness_goals(user_id,type,title,target_value,current_value) VALUES(?,?,?,?,?)', [$u, in_array($b['type'] ?? '', ['weight', 'strength', 'workouts']) ? $b['type'] : 'other', $t, $b['target_value'] ?: null, $b['current_value'] ?: null]);
  out(['id' => db()->lastInsertId()], 201);
}
function gl_update($id) {
  $u = auth_user(); $b = body();
  q('UPDATE fitness_goals SET current_value=COALESCE(?,current_value),completed=COALESCE(?,completed) WHERE id=? AND user_id=?', [$b['current_value'] ?? null, isset($b['completed']) ? (int)$b['completed'] : null, $id, $u]);
  out(['ok' => true]);
}
function gl_destroy($id) { q('DELETE FROM fitness_goals WHERE id=? AND user_id=?', [$id, auth_user()]); out(['ok' => true]); }
