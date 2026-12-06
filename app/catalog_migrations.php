<?php
declare(strict_types=1);

const RT_CATALOG_EXPANSION_VERSION = 'catalog_expansion_2026_10_v1';

/** Add this release's catalog once, preserving every existing definition and deletion. */
function rt_migrate_catalog_expansion(PDO $db): void {
    $marker = $db->prepare('SELECT value FROM settings WHERE `key`=?');
    $marker->execute([RT_CATALOG_EXPANSION_VERSION]);
    if ($marker->fetchColumn() !== false) return;

    $mysql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $lock = null;
    $begun = false;
    if ($mysql) {
        $lock = 'rt_catalog_' . substr(hash('sha256', (string)$db->query('SELECT DATABASE()')->fetchColumn()), 0, 32);
        $acquire = $db->prepare('SELECT GET_LOCK(?, 10)');
        $acquire->execute([$lock]);
        if ((int)$acquire->fetchColumn() !== 1) throw new RuntimeException('Catalog update is busy. Please retry.');
    }
    try {
        if ($mysql) $db->beginTransaction();
        else $db->exec('BEGIN IMMEDIATE');
        $begun = true;
        // Another request may have completed the migration while we waited.
        $marker->execute([RT_CATALOG_EXPANSION_VERSION]);
        if ($marker->fetchColumn() === false) {
            $exists = $db->prepare('SELECT id FROM catalog WHERE id=?');
            $insert = $db->prepare('INSERT INTO catalog (id,owner_id,definition,created_at,updated_at) VALUES (?,NULL,?,?,?)');
            foreach (rt_seed_catalog_expansion() as $definition) {
                $exists->execute([$definition['id']]);
                if ($exists->fetchColumn() !== false) continue;
                // Only duplicate IDs are ignorable; all other failures roll back the batch.
                try {
                    $insert->execute([$definition['id'], rt_json_encode($definition), rt_now(), rt_now()]);
                } catch (PDOException $e) {
                    if (!$mysql || (int)($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                }
            }
            $db->prepare('INSERT INTO settings (`key`,value) VALUES (?,?)')->execute([RT_CATALOG_EXPANSION_VERSION, rt_now()]);
        }
        if ($mysql) $db->commit();
        else $db->exec('COMMIT');
        $begun = false;
    } catch (Throwable $e) {
        if ($begun) {
            if ($mysql) { if ($db->inTransaction()) $db->rollBack(); }
            else $db->exec('ROLLBACK');
        }
        throw $e;
    } finally {
        if ($lock !== null) $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$lock]);
    }
}
