<?php
/* =========================================================
   config.php - site + database settings
   Change the DB_* values to match your PostgreSQL server.
   ========================================================= */
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'freshprep_db');
define('DB_USER', 'postgres');
define('DB_PASS', 'postgres');

define('SITE_NAME',  'FreshPrep');
define('TAX_RATE',   0.0775);    // sales tax applied at checkout
define('GITHUB_URL', 'https://github.com/');   // TODO: put the team repository URL here
define('SUPPORT_EMAIL', 'support@freshprep.example');
define('SUPPORT_PHONE', '(909) 555-0142');
