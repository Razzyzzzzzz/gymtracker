<?php
return [
  ['POST', '/auth/register', 'auth_register', false], ['POST', '/auth/login', 'auth_login', false],
  ['GET', '/me', 'auth_me'], ['PUT', '/me', 'auth_update'],
  ['GET', '/exercises', 'ex_index'], ['POST', '/exercises', 'ex_store'], ['DELETE', '/exercises/{id}', 'ex_destroy'],
  ['GET', '/routines', 'rt_index'], ['POST', '/routines', 'rt_store'], ['PUT', '/routines/{id}', 'rt_update'], ['DELETE', '/routines/{id}', 'rt_destroy'],
  ['GET', '/sessions', 'ss_index'], ['POST', '/sessions', 'ss_store'], ['GET', '/sessions/{id}', 'ss_show'], ['DELETE', '/sessions/{id}', 'ss_destroy'],
  ['GET', '/dashboard', 'st_dashboard'], ['GET', '/records', 'st_records'], ['GET', '/achievements', 'st_achievements'],
  ['GET', '/measurements', 'ms_index'], ['POST', '/measurements', 'ms_store'],
  ['GET', '/goals', 'gl_index'], ['POST', '/goals', 'gl_store'], ['PUT', '/goals/{id}', 'gl_update'], ['DELETE', '/goals/{id}', 'gl_destroy'],
];
