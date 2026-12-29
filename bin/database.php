<?php
declare(strict_types=1);

require dirname(__DIR__) . '/lib.php';
if (PHP_SAPI !== 'cli') exit(1);
umask(0077);

try {
    $command = $argv[1] ?? '';
    if ($command === 'migrate') {
        db(true);
        echo "Schema ready: " . SCHEMA_VERSION . PHP_EOL;
    } elseif ($command === 'check') {
        check_database_write();
        echo "Schema and write check passed\n";
    } elseif ($command === 'backup') {
        $destination = $argv[2] ?? '';
        if ($destination === '' || file_exists($destination) || !is_dir(dirname($destination))) {
            throw new RuntimeException('Specify a new backup file in an existing directory');
        }
        $source = app_config()['db_path'];
        if (!is_file($source)) throw new RuntimeException('Source database not found');
        $pdo = new PDO('sqlite:' . $source, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA busy_timeout=5000');
        $stmt = $pdo->prepare('VACUUM INTO ?');
        $stmt->execute([$destination]);
        chmod($destination, 0600);
        $copy = new PDO('sqlite:' . $destination);
        if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') throw new RuntimeException('Backup verification failed');
        echo "Backup verified\n";
    } elseif ($command === 'prune-consent') {
        echo 'Deleted expired receipts: ' . prune_consent(db()) . PHP_EOL;
    } elseif ($command === 'prune-leads') {
        $days = filter_var(getenv('METRIKA_LEAD_RETENTION_DAYS'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>36500]]);
        if (!$days) throw new InvalidArgumentException('Задайте срок хранения METRIKA_LEAD_RETENTION_DAYS');
        $cutoff = time() - $days * 86400;
        $pdo = db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('DELETE FROM leads WHERE created_at < ?');
        $stmt->execute([$cutoff]);
        $pdo->prepare("DELETE FROM lead_uploads WHERE created_at < ? AND state NOT IN ('processing','sending')")->execute([$cutoff]);
        $pdo->prepare('DELETE FROM lead_updates WHERE created_at < ?')->execute([time()-2*86400]);
        $pdo->commit();
        echo 'Deleted expired leads: ' . $stmt->rowCount() . PHP_EOL;
    } elseif ($command === 'audit') {
        // Counts only: never print stored paths, domains or secrets.
        $pdo = db();
        $report = ['invalid_site_ids' => 0, 'orphans' => []];
        foreach ($pdo->query('SELECT id FROM sites') as $row) {
            if (clean_site_id($row['id']) === '') $report['invalid_site_ids']++;
        }
        foreach (site_data_tables() as $table) {
            $report['orphans'][$table] = (int)$pdo->query("SELECT COUNT(*) FROM {$table} WHERE site_id NOT IN (SELECT id FROM sites)")->fetchColumn();
        }
        echo json_encode($report, JSON_PRETTY_PRINT) . PHP_EOL;
    } else {
        throw new RuntimeException('Usage: php bin/database.php migrate | check | backup NEW_PATH | audit | prune-consent | prune-leads');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
