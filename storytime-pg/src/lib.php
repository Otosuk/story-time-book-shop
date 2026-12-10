<?php
declare(strict_types=1);

function pdo(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = sprintf('pgsql:host=%s;port=5432;dbname=%s', getenv('DB_HOST') ?: 'db', getenv('DB_NAME') ?: 'store_db');
    for ($i = 1; ; $i++) {                       // несколько попыток: БД может ещё стартовать
        try {
            return $pdo = new PDO($dsn, getenv('DB_USER') ?: '', getenv('DB_PASSWORD') ?: '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            if ($i >= 3) throw $e;
            usleep(500000 * $i);
        }
    }
}
function q(string $sql, array $p = []): PDOStatement { $s = pdo()->prepare($sql); $s->execute($p); return $s; }
