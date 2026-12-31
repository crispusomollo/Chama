<?php

/**
 * Standalone SQLite Malformed Database Recovery & WAL Cleanup Utility
 * Usage: php recover_sqlite.php [optional_path_to_sqlite_file]
 */

if (php_sapi_name() !== 'cli') {
    exit("Run this script from the command line: php recover_sqlite.php\n");
}

$dbPath = $argv[1] ?? __DIR__ . '/database/database.sqlite';
$dbPath = realpath($dbPath) ?: $dbPath;

if (!file_exists($dbPath)) {
    exit("❌ Database file not found at: {$dbPath}\n");
}

$backupDir = dirname($dbPath) . '/recovery_backups_' . date('Ymd_His');
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

echo "📦 Creating safety backup in: {$backupDir}\n";
copy($dbPath, $backupDir . '/database.sqlite.broken');

foreach (['-wal', '-shm'] as $suffix) {
    $sidecar = $dbPath . $suffix;
    if (file_exists($sidecar)) {
        copy($sidecar, $backupDir . '/database.sqlite' . $suffix);
        @unlink($sidecar);
        echo "🧹 Removed stale sidecar file: database.sqlite{$suffix}\n";
    }
}

echo "🔍 Running SQLite integrity check...\n";
$isHealthy = false;

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $result = $pdo->query('PRAGMA integrity_check;')->fetchAll(PDO::FETCH_COLUMN);
    $pdo = null; // Close handle immediately

    if (count($result) === 1 && strtolower(trim($result[0])) === 'ok') {
        $isHealthy = true;
    } else {
        echo "⚠️ Integrity check reported errors:\n - " . implode("\n - ", $result) . "\n";
    }
} catch (Throwable $e) {
    echo "⚠️ PDO open/check failed: " . $e->getMessage() . "\n";
}

if ($isHealthy) {
    echo "✅ Database integrity is OK! Stale WAL/SHM locks were cleared.\n";
    exit(0);
}

echo "🛠️ Attempting automated schema & data salvage into a fresh SQLite file...\n";
$rebuiltPath = $dbPath . '.rebuilt';
if (file_exists($rebuiltPath)) {
    @unlink($rebuiltPath);
}

// Method 1: Prefer native sqlite3 CLI `.recover` if installed on the machine
$sqliteBin = trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where sqlite3 2>NUL' : 'which sqlite3 2>/dev/null'));

if ($sqliteBin !== '') {
    echo "⚙️ Using native sqlite3 CLI .recover command...\n";
    $cmd = escapeshellarg($sqliteBin) . ' ' . escapeshellarg($dbPath) . ' ".recover" | ' . escapeshellarg($sqliteBin) . ' ' . escapeshellarg($rebuiltPath);
    shell_exec($cmd);
} else {
    // Method 2: Pure PHP SQLite3 table-by-table salvage (works on any Windows/Mac/Linux PHP setup)
    echo "⚙️ Using pure PHP SQLite3 salvage engine...\n";
    try {
        $src = new SQLite3($dbPath, SQLITE3_OPEN_READONLY);
        $dst = new SQLite3($rebuiltPath, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
        $dst->exec('PRAGMA journal_mode = DELETE;');
        $dst->exec('PRAGMA foreign_keys = OFF;');

        // 1. Recreate tables first
        $tables = $src->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND sql IS NOT NULL");
        $tableNames = [];
        while ($row = $tables->fetchArray(SQLITE3_ASSOC)) {
            $tableNames[] = $row['name'];
            $dst->exec($row['sql'] . ';');
        }

        // 2. Copy readable rows from each table
        foreach ($tableNames as $table) {
            $escapedTable = '"' . str_replace('"', '""', $table) . '"';
            $res = @$src->query("SELECT * FROM {$escapedTable}");
            if (!$res) {
                echo "   ⚠️ Skipped unreadable table: {$table}\n";
                continue;
            }

            $copied = 0;
            $dst->exec('BEGIN TRANSACTION;');
            while ($data = @$res->fetchArray(SQLITE3_ASSOC)) {
                $cols = array_keys($data);
                $colList = implode(', ', array_map(fn($c) => '"' . str_replace('"', '""', $c) . '"', $cols));
                $placeholders = implode(', ', array_map(fn($c) => ':' . preg_replace('/[^a-zA-Z0-9_]/', '_', $c), $cols));

                $stmt = $dst->prepare("INSERT INTO {$escapedTable} ({$colList}) VALUES ({$placeholders})");
                foreach ($data as $k => $v) {
                    $param = ':' . preg_replace('/[^a-zA-Z0-9_]/', '_', $k);
                    $stmt->bindValue($param, $v, is_null($v) ? SQLITE3_NULL : (is_int($v) ? SQLITE3_INTEGER : (is_float($v) ? SQLITE3_FLOAT : SQLITE3_TEXT)));
                }
                @$stmt->execute();
                $copied++;
            }
            $dst->exec('COMMIT;');
            echo "   ✔ Salvaged {$copied} rows from [{$table}]\n";
        }

        // 3. Recreate indexes & triggers
        $extras = $src->query("SELECT sql FROM sqlite_master WHERE type IN ('index', 'trigger') AND name NOT LIKE 'sqlite_%' AND sql IS NOT NULL");
        while ($extra = $extras->fetchArray(SQLITE3_ASSOC)) {
            @$dst->exec($extra['sql'] . ';');
        }

        $src->close();
        $dst->close();
    } catch (Throwable $e) {
        exit("❌ Automated salvage failed: " . $e->getMessage() . "\nYour original file is untouched in {$backupDir}.\n");
    }
}

// Verify the rebuilt file before swapping
try {
    $verify = new PDO('sqlite:' . $rebuiltPath);
    $check = $verify->query('PRAGMA integrity_check;')->fetchAll(PDO::FETCH_COLUMN);
    $verify = null;

    if (count($check) === 1 && strtolower(trim($check[0])) === 'ok') {
        rename($rebuiltPath, $dbPath);
        echo "🎉 Recovery complete! Rebuilt database passed integrity_check and replaced {$dbPath}.\n";
    } else {
        echo "❌ Rebuilt database still failed integrity check. Original preserved in {$backupDir}.\n";
    }
} catch (Throwable $e) {
    echo "❌ Verification failed: " . $e->getMessage() . "\n";
}

