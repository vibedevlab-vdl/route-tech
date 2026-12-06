<?php
declare(strict_types=1);

require_once __DIR__ . '/catalog_migrations.php';

function rt_config(): array {
    static $config;
    if (isset($config)) return $config;
    $file = __DIR__ . '/config.php';
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) return $config = $loaded;
    }
    return $config = [
        'driver' => getenv('ROUTETECH_DB_DRIVER') ?: 'mysql',
        'mysql' => [
            'host' => getenv('ROUTETECH_DB_HOST') ?: '127.0.0.1',
            'port' => (int)(getenv('ROUTETECH_DB_PORT') ?: 3306),
            'database' => getenv('ROUTETECH_DB_NAME') ?: 'routetech_db',
            'username' => getenv('ROUTETECH_DB_USER') ?: 'root',
            'password' => getenv('ROUTETECH_DB_PASS') !== false ? (string)getenv('ROUTETECH_DB_PASS') : '',
            'socket' => getenv('ROUTETECH_DB_SOCKET') ?: '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock',
        ],
        'sqlite' => [
            'data_dir' => getenv('ROUTETECH_DATA_DIR') ?: '/Applications/XAMPP/xamppfiles/var/route-tech',
        ],
    ];
}

function rt_data_dir(): string {
    static $dir;
    if (isset($dir)) return $dir;
    $config = rt_config();
    $defaultDataDir = is_dir('/Applications/XAMPP/xamppfiles/var/route-tech')
        ? '/Applications/XAMPP/xamppfiles/var/route-tech'
        : (isset($_SERVER['DOCUMENT_ROOT']) && is_dir(dirname($_SERVER['DOCUMENT_ROOT'])) && dirname($_SERVER['DOCUMENT_ROOT']) !== '/'
            ? dirname($_SERVER['DOCUMENT_ROOT']) . '/route-tech-data'
            : sys_get_temp_dir() . '/route-tech-data');
    $path = rtrim(getenv('ROUTETECH_DATA_DIR') ?: ($config['sqlite']['data_dir'] ?? $defaultDataDir), '/');
    if (!str_starts_with($path, '/')) throw new RuntimeException('ROUTETECH_DATA_DIR must be an absolute path.');
    if (!is_dir($path) && !@mkdir($path, 0770, true) && !is_dir($path)) throw new RuntimeException('Cannot create RouteTech data directory. Run scripts/setup.php or configure a writable ROUTETECH_DATA_DIR outside htdocs.');
    $real = realpath($path);
    $webRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__);
    $projectRoot = dirname(__DIR__);
    if (!$real || $real === $webRoot || str_starts_with($real . '/', $webRoot . '/') || $real === $projectRoot || str_starts_with($real . '/', $projectRoot . '/')) throw new RuntimeException('RouteTech data directory must be outside the document root.');
    if (!is_writable($real)) throw new RuntimeException('RouteTech data directory is not writable by PHP.');
    foreach (['sessions','uploads'] as $child) if (!is_dir("$real/$child") && !@mkdir("$real/$child", 0770, true) && !is_dir("$real/$child")) throw new RuntimeException('Cannot create private storage directories.');
    return $dir = $real;
}

function rt_init_mysql(PDO $db): void {
    $required = ['google_identities','users','catalog','projects','project_definitions','templates','assets','settings','login_attempts','audit'];
    $existing = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff($required, $existing)) {
        $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        if ($schema === false) throw new RuntimeException('Database schema is unavailable.');
        $db->exec($schema);
    }
    // Seed each database once. Never overwrite edits or resurrect deleted seeds.
    $seeded = $db->query("SELECT value FROM settings WHERE `key`='catalog_seed_v1'")->fetchColumn();
    if ($seeded !== false) return;
    $lock = 'rt_seed_' . substr(hash('sha256', (string)$db->query('SELECT DATABASE()')->fetchColumn()), 0, 32);
    $acquire = $db->prepare('SELECT GET_LOCK(?, 10)');
    $acquire->execute([$lock]);
    if ((int)$acquire->fetchColumn() !== 1) throw new RuntimeException('Database initialization is busy. Please retry.');
    try {
        if ($db->query("SELECT value FROM settings WHERE `key`='catalog_seed_v1'")->fetchColumn() !== false) return;
        $db->beginTransaction();
        $insert = $db->prepare('INSERT IGNORE INTO catalog (id,owner_id,definition,created_at,updated_at) VALUES (?,NULL,?,?,?)');
        foreach (rt_seed_catalog() as $definition) {
            $definition['ownerId'] = null;
            $insert->execute([$definition['id'], rt_json_encode($definition), rt_now(), rt_now()]);
        }
        $insertTemplate = $db->prepare('INSERT IGNORE INTO templates (id,document) VALUES (?,?)');
        foreach (rt_seed_templates() as $template) $insertTemplate->execute([$template['id'], rt_json_encode($template)]);
        $db->exec("INSERT INTO settings (`key`,value) VALUES ('catalog_seed_v1','1')");
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    } finally {
        $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
}

function rt_db_sqlite(): PDO {
    static $sqliteDb;
    if ($sqliteDb instanceof PDO) return $sqliteDb;
    $file = rt_data_dir() . '/routetech.sqlite';
    $sqliteDb = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    @chmod($file, 0660);
    $sqliteDb->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000; PRAGMA journal_mode=WAL;');
    if ((int)$sqliteDb->query('PRAGMA user_version')->fetchColumn() < 1) {
        $sqliteDb->exec('BEGIN IMMEDIATE');
        try {
            if ((int)$sqliteDb->query('PRAGMA user_version')->fetchColumn() < 1) {
                $sqliteDb->exec("CREATE TABLE users (id TEXT PRIMARY KEY,name TEXT NOT NULL,email TEXT NOT NULL UNIQUE COLLATE NOCASE,google_id TEXT,password_hash TEXT NOT NULL,role TEXT NOT NULL CHECK(role IN ('admin','user')),preferences TEXT NOT NULL DEFAULT '{}',created_at TEXT NOT NULL);
                    CREATE INDEX idx_users_google_id ON users(google_id);
                    CREATE TABLE catalog (id TEXT PRIMARY KEY,owner_id TEXT REFERENCES users(id),definition TEXT NOT NULL,created_at TEXT NOT NULL,updated_at TEXT NOT NULL);
                    CREATE INDEX catalog_owner ON catalog(owner_id);
                    CREATE TABLE projects (id TEXT PRIMARY KEY,owner_id TEXT NOT NULL REFERENCES users(id),name TEXT NOT NULL,description TEXT NOT NULL DEFAULT '',category TEXT NOT NULL DEFAULT '',graph TEXT NOT NULL,revision INTEGER NOT NULL DEFAULT 1,created_at TEXT NOT NULL,updated_at TEXT NOT NULL);
                    CREATE INDEX projects_owner ON projects(owner_id,updated_at);
                    CREATE TABLE project_definitions (project_id TEXT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,definition_id TEXT NOT NULL REFERENCES catalog(id) ON DELETE RESTRICT,PRIMARY KEY(project_id,definition_id));
                    CREATE TABLE templates (id TEXT PRIMARY KEY,document TEXT NOT NULL);
                    CREATE TABLE assets (id TEXT PRIMARY KEY,owner_id TEXT NOT NULL REFERENCES users(id),mime TEXT NOT NULL,filename TEXT NOT NULL,original_name TEXT NOT NULL,bytes INTEGER NOT NULL,created_at TEXT NOT NULL);
                    CREATE TABLE settings (key TEXT PRIMARY KEY,value TEXT NOT NULL);
                    CREATE TABLE login_attempts (bucket TEXT PRIMARY KEY,attempts INTEGER NOT NULL,window_start INTEGER NOT NULL);
                    CREATE TABLE audit (id INTEGER PRIMARY KEY AUTOINCREMENT,actor_id TEXT REFERENCES users(id),action TEXT NOT NULL,target TEXT NOT NULL,created_at TEXT NOT NULL);
                    INSERT INTO settings (key,value) VALUES ('brand','RouteTech');");
                $insert = $sqliteDb->prepare('INSERT INTO catalog (id,owner_id,definition,created_at,updated_at) VALUES (?,NULL,?,?,?)');
                foreach (rt_seed_catalog() as $definition) { $definition['ownerId'] = null; $insert->execute([$definition['id'], rt_json_encode($definition), rt_now(), rt_now()]); }
                $templateInsert = $sqliteDb->prepare('INSERT INTO templates (id,document) VALUES (?,?)');
                foreach (rt_seed_templates() as $template) $templateInsert->execute([$template['id'], rt_json_encode($template)]);
                $sqliteDb->exec('PRAGMA user_version=1');
            }
            $sqliteDb->exec('COMMIT');
        } catch (Throwable $e) { $sqliteDb->exec('ROLLBACK'); $sqliteDb = null; throw $e; }
    }
    if ((int)$sqliteDb->query('PRAGMA user_version')->fetchColumn() < 2) {
        $sqliteDb->exec('BEGIN IMMEDIATE');
        try {
            $sqliteDb->exec("CREATE TABLE IF NOT EXISTS google_identities (subject TEXT PRIMARY KEY COLLATE BINARY,user_id TEXT NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,created_at TEXT NOT NULL); PRAGMA user_version=2;");
            $sqliteDb->exec('COMMIT');
        } catch (Throwable $e) { $sqliteDb->exec('ROLLBACK'); throw $e; }
    }
    try { rt_migrate_catalog_expansion($sqliteDb); }
    catch (Throwable $e) { $sqliteDb = null; throw $e; }
    return $sqliteDb;
}

function rt_db(): PDO {
    static $db;
    if ($db instanceof PDO) return $db;
    $config = rt_config();
    $driver = strtolower($config['driver'] ?? 'mysql');
    if ($driver === 'sqlite') return $db = rt_db_sqlite();
    if ($driver !== 'mysql') throw new RuntimeException('Unsupported database driver.');
    $my = $config['mysql'];
    $dsns = ["mysql:host={$my['host']};port={$my['port']};dbname={$my['database']};charset=utf8mb4"];
    if (!empty($my['socket']) && file_exists($my['socket'])) $dsns[] = "mysql:unix_socket={$my['socket']};dbname={$my['database']};charset=utf8mb4";
    $connection = null;
    foreach ($dsns as $dsn) {
        try {
            $connection = new PDO($dsn, $my['username'], $my['password'], [
                PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES=>false,
            ]);
            break;
        } catch (PDOException $e) { $lastError = $e; }
    }
    if (!$connection) throw new RuntimeException('MySQL is unavailable. Start MySQL in XAMPP and check the configured database connection.', 503, $lastError ?? null);
    rt_init_mysql($connection);
    rt_migrate_catalog_expansion($connection);
    return $db = $connection;
}

function rt_transaction(callable $work): mixed {
    $db = rt_db();
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $db->exec('BEGIN IMMEDIATE');
    } else {
        $db->beginTransaction();
    }
    try {
        $result = $work($db);
        if ($driver === 'sqlite') {
            $db->exec('COMMIT');
        } else {
            $db->commit();
        }
        return $result;
    } catch (Throwable $e) {
        if ($driver === 'sqlite') {
            $db->exec('ROLLBACK');
        } else {
            $db->rollBack();
        }
        throw $e;
    }
}

function rt_templates(): array {
    return array_map(fn($row)=>json_decode($row['document'],true,64,JSON_THROW_ON_ERROR),rt_db()->query('SELECT document FROM templates ORDER BY id')->fetchAll());
}
