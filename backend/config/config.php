<?php
// Set via environment variables in production. Never commit real secrets.
define('SECRET', getenv('FT_SECRET') ?: 'CHANGE_ME_TO_A_LONG_RANDOM_STRING');
define('ALLOWED_ORIGIN', getenv('FT_ORIGIN') ?: '*'); // set to your frontend URL in production
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'fittrack');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
