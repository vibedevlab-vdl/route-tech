<?php
declare(strict_types=1);

function rt_data_dir(): string {
    static $dir;
    if (isset($dir)) return $dir;
    $path = rtrim(getenv('ROUTETECH_DATA_DIR') ?: '/Applications/XAMPP/xamppfiles/var/route-tech', '/');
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

function rt_db(): PDO {
    static $db;
    if ($db instanceof PDO) return $db;
    $file = rt_data_dir() . '/routetech.sqlite';
    $db = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    @chmod($file, 0660);
    $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000; PRAGMA journal_mode=WAL;');
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 1) {
        $db->exec('BEGIN IMMEDIATE');
        try {
            // Recheck after acquiring the write lock; simultaneous first visitors must not reseed.
            if ((int)$db->query('PRAGMA user_version')->fetchColumn() < 1) {
                $db->exec("CREATE TABLE users (id TEXT PRIMARY KEY,name TEXT NOT NULL,email TEXT NOT NULL UNIQUE COLLATE NOCASE,password_hash TEXT NOT NULL,role TEXT NOT NULL CHECK(role IN ('admin','user')),preferences TEXT NOT NULL DEFAULT '{}',created_at TEXT NOT NULL);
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
                $insert = $db->prepare('INSERT INTO catalog (id,owner_id,definition,created_at,updated_at) VALUES (?,NULL,?,?,?)');
                foreach (rt_seed_catalog() as $definition) { $definition['ownerId'] = null; $insert->execute([$definition['id'], rt_json_encode($definition), rt_now(), rt_now()]); }
                $templateInsert = $db->prepare('INSERT INTO templates (id,document) VALUES (?,?)');
                foreach (rt_seed_templates() as $template) $templateInsert->execute([$template['id'], rt_json_encode($template)]);
                $db->exec('PRAGMA user_version=1');
            }
            $db->exec('COMMIT');
        } catch (Throwable $e) { $db->exec('ROLLBACK'); $db = null; throw $e; }
    }
    return $db;
}

function rt_transaction(callable $work): mixed {
    $db = rt_db(); $db->exec('BEGIN IMMEDIATE');
    try { $result = $work($db); $db->exec('COMMIT'); return $result; }
    catch (Throwable $e) { $db->exec('ROLLBACK'); throw $e; }
}
function rt_templates(): array { return array_map(fn($row)=>json_decode($row['document'],true,64,JSON_THROW_ON_ERROR),rt_db()->query('SELECT document FROM templates ORDER BY rowid')->fetchAll()); }
