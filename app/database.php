<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';

function connectDatabase(): PDO
{
    $dsn = getenv('FARM_DSN');
    if ($dsn) {
        $user = getenv('FARM_USER');
        $password = getenv('FARM_PASSWORD');
    } else {
        $dsn = 'mysql:unix_socket=' . realpath(ROOT) . '/var/mysql.sock;dbname=farmconnect;charset=utf8mb4';
        $user = 'farm_app';
        $password = trim(file_get_contents(ROOT . '/var/db-password'));
    }
    $db = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $db->exec("SET time_zone = '+00:00'");
    return $db;
}

function query(string $sql, array $params = []): PDOStatement
{
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function row(string $sql, array $params = []): ?array
{
    return query($sql, $params)->fetch() ?: null;
}

function transaction(callable $operation): void
{
    global $db;
    $db->beginTransaction();
    try {
        $operation();
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
