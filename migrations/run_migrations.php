<?php
require_once __DIR__ . '/../config/db.php';

function ensureMigrationsTable($pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS migrations_applied (
            id INT AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

function getApplied($pdo) {
    $stmt = $pdo->query("SELECT filename FROM migrations_applied");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function applyMigration($pdo, $file) {
    $sql = file_get_contents($file);
    $pdo->exec($sql);
    $stmt = $pdo->prepare("INSERT INTO migrations_applied (filename) VALUES (:f)");
    $stmt->execute([':f' => basename($file)]);
    echo "Applied: " . basename($file) . PHP_EOL;
}

ensureMigrationsTable($conn);
$applied = getApplied($conn);
$files = glob(__DIR__ . '/*.sql');
sort($files);

foreach ($files as $f) {
    if (!in_array(basename($f), $applied)) {
        applyMigration($conn, $f);
    } else {
        echo "Skipped (already applied): " . basename($f) . PHP_EOL;
    }
}

echo "Migrations finished." . PHP_EOL;
