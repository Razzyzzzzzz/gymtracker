<?php
const GROUPS = ['chest', 'back', 'shoulders', 'biceps', 'triceps', 'legs', 'abs', 'cardio'];
function ex_index() { $u = auth_user(); out(q('SELECT * FROM exercises WHERE user_id IS NULL OR user_id=? ORDER BY muscle_group,name', [$u])->fetchAll()); }
function ex_store() {
  $u = auth_user(); $b = body(); $name = clean($b['name'] ?? '', 120);
  if ($name === '' || !in_array($b['muscle_group'] ?? '', GROUPS)) fail('Name and valid muscle group required');
  q('INSERT INTO exercises(user_id,name,muscle_group,equipment,instructions) VALUES(?,?,?,?,?)', [$u, $name, $b['muscle_group'], clean($b['equipment'] ?? '', 100), clean($b['instructions'] ?? '', 2000)]);
  out(q('SELECT * FROM exercises WHERE id=?', [db()->lastInsertId()])->fetch(), 201);
}
function ex_destroy($id) { $u = auth_user(); q('DELETE FROM exercises WHERE id=? AND user_id=?', [$id, $u])->rowCount() ? out(['ok' => true]) : fail('Not found', 404); }
