<?php
define('DB_HOST',     getenv('DB_HOST')     ?: 'mariadb');
define('DB_NAME',     getenv('DB_NAME')     ?: 'fridge_db');
define('DB_USER',     getenv('DB_USER')     ?: 'fridge_user');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: 'fridge1234');
define('N8N_BASE_URL',    getenv('N8N_BASE_URL')    ?: 'http://n8n:5678');
define('OLLAMA_URL',      getenv('OLLAMA_BASE_URL') ?: 'http://172.19.0.1:11434');
define('YOUTUBE_API_KEY', getenv('YOUTUBE_API_KEY') ?: '');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
