<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';

$pdo = Database::getConnection();
$migrator = new Database\Migrator($pdo, Database::driver(), __DIR__ . '/database/migrations');

$command = $argv[1] ?? ($_GET['cmd'] ?? 'up');

if ($command === 'status') {
    $rows = $migrator->status();
    if (PHP_SAPI === 'cli') {
        foreach ($rows as $row) {
            echo sprintf("%-45s %-10s %s\n", $row['migration'], $row['status'], $row['executed_at'] ?? '-');
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode($rows, JSON_PRETTY_PRINT);
    }
    exit(0);
}

$executed = $migrator->run();
if (PHP_SAPI === 'cli') {
    if (empty($executed)) {
        echo "Nothing to migrate. All migrations are already up to date.\n";
    } else {
        foreach ($executed as $name) {
            echo "Migrated: {$name}\n";
        }
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['migrated' => $executed], JSON_PRETTY_PRINT);
}
