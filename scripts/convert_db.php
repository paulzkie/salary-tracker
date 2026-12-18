<?php
// scripts/convert_db.php
// Usage: php scripts/convert_db.php

$envFile = __DIR__ . '/../.env';
if (!file_exists($envFile)) {
    echo ".env file not found at $envFile\n";
    exit(1);
}

$env = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$vars = [];
foreach ($env as $line) {
    if (strpos(trim($line), '#') === 0) continue;
    if (!str_contains($line, '=')) continue;
    [$k, $v] = explode('=', $line, 2);
    $k = trim($k);
    $v = trim($v);
    $v = trim($v, "\"'");
    $vars[$k] = $v;
}

$host = $vars['DB_HOST'] ?? '127.0.0.1';
$db = $vars['DB_DATABASE'] ?? 'salary_tracker';
$user = $vars['DB_USERNAME'] ?? 'root';
$pass = $vars['DB_PASSWORD'] ?? '';
$port = $vars['DB_PORT'] ?? '3306';

echo "Connecting to MySQL at $host:$port, database $db as $user\n";

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
    ]);
} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

try {
    $tables = $pdo->prepare("SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema");
    $tables->execute([':schema' => $db]);
    $list = $tables->fetchAll();
    if (empty($list)) {
        echo "No tables found in database $db\n";
        exit(0);
    }

    foreach ($list as $row) {
        $t = $row['TABLE_NAME'];
        $engine = $row['ENGINE'];
        $coll = $row['TABLE_COLLATION'];

        echo "Processing table: $t (engine=$engine, collation=$coll)\n";

        if (strtolower($engine) !== 'innodb') {
            $sql = "ALTER TABLE `{$t}` ENGINE=InnoDB";
            echo " - Running: $sql\n";
            try {
                $pdo->exec($sql);
            } catch (Exception $e) {
                echo "   !! Failed to change engine for $t: " . $e->getMessage() . "\n";
            }
        } else {
            echo " - Engine already InnoDB\n";
        }

        if ($coll !== 'utf8mb4_unicode_ci') {
            $sql = "ALTER TABLE `{$t}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
            echo " - Running: $sql\n";
            try {
                $pdo->exec($sql);
            } catch (Exception $e) {
                echo "   !! Failed to convert collation for $t: " . $e->getMessage() . "\n";
            }
        } else {
            echo " - Collation already utf8mb4_unicode_ci\n";
        }
    }

    echo "Done.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

return 0;
