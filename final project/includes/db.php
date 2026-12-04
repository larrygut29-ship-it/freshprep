<?php
/* =========================================================
   db.php - PDO connection to PostgreSQL
   Every query in the site uses prepared statements.
   ========================================================= */
require_once __DIR__ . '/config.php';

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<!DOCTYPE html><html><head><title>Database unavailable</title></head>'
               . '<body style="font-family:sans-serif;max-width:600px;margin:60px auto;line-height:1.5">'
               . '<h1>Database not connected</h1>'
               . '<p>FreshPrep could not connect to PostgreSQL. Check the settings in '
               . '<code>includes/config.php</code> and make sure <code>database/schema.sql</code> '
               . 'and <code>database/seed.sql</code> have been run. See README.md.</p></body></html>';
            exit;
        }
    }
    return $pdo;
}
