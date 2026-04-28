<?php

declare(strict_types=1);

namespace Zipline;

use PDO;

/**
 * Owns the PDO connection and bootstraps the schema on first use.
 */
final class Database
{
    private ?PDO $pdo = null;

    public function __construct(private readonly string $path)
    {
    }

    public function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $pdo = new PDO('sqlite:' . $this->path, options: [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA foreign_keys = ON;');

        $this->pdo = $pdo;
        $this->migrate();

        return $pdo;
    }

    private function migrate(): void
    {
        $this->pdo?->exec(
            <<<SQL
            CREATE TABLE IF NOT EXISTS links (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                code        TEXT    NOT NULL UNIQUE,
                target      TEXT    NOT NULL,
                clicks      INTEGER NOT NULL DEFAULT 0,
                created_at  TEXT    NOT NULL DEFAULT (datetime('now'))
            );
            SQL
        );
    }
}
