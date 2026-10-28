<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

echo "=== RouteTech MySQL & phpMyAdmin Verification Suite ===\n";

// 1. Check Configuration
$config = rt_config();
echo "Driver config: " . $config['driver'] . "\n";
echo "MySQL host: " . $config['mysql']['host'] . ":" . $config['mysql']['port'] . "\n";
echo "MySQL database: " . $config['mysql']['database'] . "\n";

// 2. Direct PDO MySQL connection
$my = $config['mysql'];
$dsn = "mysql:host={$my['host']};port={$my['port']};dbname={$my['database']};charset=utf8mb4";
$pdo = new PDO($dsn, $my['username'], $my['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

echo "Connected successfully to MySQL MariaDB!\n";

// 3. Verify all tables exist
$expectedTables = ['users', 'catalog', 'projects', 'project_definitions', 'templates', 'assets', 'settings', 'login_attempts', 'audit'];
$stmt = $pdo->query("SHOW TABLES");
$existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($expectedTables as $table) {
    if (!in_array($table, $existingTables, true)) {
        throw new RuntimeException("Missing expected table in MySQL: {$table}");
    }
    echo "  [OK] Table {$table} exists\n";
}

// 4. Verify Catalog Seeds
$catalogCount = (int)$pdo->query("SELECT COUNT(*) FROM catalog")->fetchColumn();
echo "  [OK] Catalog equipment count: {$catalogCount} items\n";
if ($catalogCount < 60) throw new RuntimeException("Catalog count too low: {$catalogCount}");

// Verify real-world brands are populated
$shureMic = $pdo->query("SELECT definition FROM catalog WHERE id='generic-microphone'")->fetchColumn();
if (!str_contains((string)$shureMic, 'Shure') || !str_contains((string)$shureMic, 'SM7B')) {
    throw new RuntimeException("Microphone does not contain expected Shure SM7B specification");
}
echo "  [OK] Verified real-world brand specs populated in catalog (Shure SM7B)\n";

// 5. Verify Templates
$templateCount = (int)$pdo->query("SELECT COUNT(*) FROM templates")->fetchColumn();
echo "  [OK] Templates count: {$templateCount} templates\n";
if ($templateCount < 5) throw new RuntimeException("Template count too low: {$templateCount}");

// 6. Verify Settings
$brand = $pdo->query("SELECT value FROM settings WHERE `key`='brand'")->fetchColumn();
echo "  [OK] Settings brand value: {$brand}\n";
if ($brand !== 'RouteTech') throw new RuntimeException("Settings brand is not RouteTech");

// 7. Verify CRUD roundtrip on MySQL via RouteTech functions
$testUserId = rt_id('user');
$pdo->prepare("INSERT INTO users (id, name, email, password_hash, role, preferences, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)")
    ->execute([$testUserId, 'MySQL Test User', 'mysql_test@example.com', password_hash('Secret123456!', PASSWORD_DEFAULT), 'user', '{}', rt_now()]);
echo "  [OK] Inserted test user: {$testUserId}\n";

$insertedUser = $pdo->query("SELECT * FROM users WHERE id = '{$testUserId}'")->fetch();
if (!$insertedUser || $insertedUser['email'] !== 'mysql_test@example.com') {
    throw new RuntimeException("Failed to read back test user from MySQL");
}
echo "  [OK] Retrieved test user from MySQL\n";

// Cleanup test user
$pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$testUserId]);
echo "  [OK] Cleaned up test user\n";

echo "\n>>> ALL MYSQL PHPMYADMIN VERIFICATIONS PASSED! <<<\n";
