<?php
declare(strict_types=1);

namespace Database;

use PDO;

final class Migrator
{
    private PDO $pdo;
    private string $driver;
    private string $migrationsDir;

    public function __construct(PDO $pdo, string $driver, string $migrationsDir)
    {
        $this->pdo = $pdo;
        $this->driver = $driver;
        $this->migrationsDir = rtrim($migrationsDir, '/\\');
    }

    public function ensureMigrationsTable(): void
    {
        if ($this->driver === 'mysql') {
            $sql = <<<SQL
CREATE TABLE IF NOT EXISTS migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    migration VARCHAR(255) NOT NULL UNIQUE,
    batch INT NOT NULL,
    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
        } else {
            $sql = <<<SQL
CREATE TABLE IF NOT EXISTS migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    migration TEXT NOT NULL UNIQUE,
    batch INTEGER NOT NULL,
    executed_at TEXT DEFAULT CURRENT_TIMESTAMP
);
SQL;
        }

        $this->pdo->exec($sql);
    }

    /**
     * @return string[] Executed migration filenames
     */
    public function run(): array
    {
        $this->ensureMigrationsTable();

        $applied = $this->pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $appliedSet = array_flip($applied ?: []);

        $files = glob($this->migrationsDir . '/*.php') ?: [];
        sort($files);

        $batch = (int) $this->pdo->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn() + 1;
        $executed = [];

        foreach ($files as $file) {
            $name = basename($file);
            if (isset($appliedSet[$name])) {
                continue;
            }

            $migration = require $file;
            if (!is_array($migration) || !isset($migration['up'])) {
                continue;
            }

            $sql = is_callable($migration['up'])
                ? $migration['up']($this->driver)
                : (string) $migration['up'];

            $this->pdo->exec($sql);

            $stmt = $this->pdo->prepare('INSERT INTO migrations (migration, batch) VALUES (:migration, :batch)');
            $stmt->execute([
                ':migration' => $name,
                ':batch' => $batch,
            ]);

            $executed[] = $name;
        }

        return $executed;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function status(): array
    {
        $this->ensureMigrationsTable();
        $applied = $this->pdo->query('SELECT migration, batch, executed_at FROM migrations ORDER BY id ASC')->fetchAll();
        $appliedMap = [];
        foreach ($applied as $row) {
            $appliedMap[$row['migration']] = $row;
        }

        $files = glob($this->migrationsDir . '/*.php') ?: [];
        sort($files);

        $list = [];
        foreach ($files as $file) {
            $name = basename($file);
            $list[] = [
                'migration' => $name,
                'status' => isset($appliedMap[$name]) ? 'Applied' : 'Pending',
                'batch' => $appliedMap[$name]['batch'] ?? null,
                'executed_at' => $appliedMap[$name]['executed_at'] ?? null,
            ];
        }

        return $list;
    }
}
