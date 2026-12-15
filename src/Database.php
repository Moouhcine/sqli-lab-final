<?php
declare(strict_types=1);

const LAB_DATABASE_UNAVAILABLE = 'La base de données est momentanément indisponible.';

final class LabDatabaseUnavailable extends RuntimeException
{
}

function labDatabase(bool $sendUnavailableResponse = true): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db';
    $port = getenv('DB_PORT') ?: '3306';
    $database = getenv('DB_NAME') ?: 'sqli_lab';
    $username = getenv('DB_USER') ?: 'sqli_app';
    $password = getenv('DB_PASSWORD') ?: '';

    try {
        $connection = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ]);
        $connection->exec('SET SESSION max_execution_time = 3000');
        $pdo = $connection;
    } catch (PDOException $exception) {
        error_log('Connexion MySQL du labo : ' . $exception->getMessage());
        if (!$sendUnavailableResponse) {
            throw new LabDatabaseUnavailable(LAB_DATABASE_UNAVAILABLE);
        }
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        exit(LAB_DATABASE_UNAVAILABLE);
    }

    return $pdo;
}
