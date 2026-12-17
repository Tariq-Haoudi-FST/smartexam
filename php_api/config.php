<?php
// Configure these values for your local environment.
define('DB_HOST', 'localhost');
define('DB_NAME', 'smartexam');
define('DB_USER', 'root');
define('DB_PASS', 'ayatariq123');
define('API_TOKEN', 'SmartExam_2026_MySecret_987654321_XYZ');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}
