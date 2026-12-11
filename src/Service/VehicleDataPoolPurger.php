<?php

namespace App\Service;

use App\Entity\VehicleDataPool;
use Doctrine\DBAL\Connection;
use Meilisearch\Client as MeilisearchClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class VehicleDataPoolPurger
{
    /** Verzeichnisse mit globalen Dateien, die nie automatisch gelöscht werden. */
    private const PROTECTED_UPLOAD_DIRS = ['uploads/brand-master/', 'uploads/media/', 'uploads/vehicle-type/'];

    private const MEILI_INDICES = ['vehicle_brands', 'vehicle_series', 'vehicle_models', 'vehicle_engines'];

    /** Spalten, die Dateipfade enthalten können: Tabelle => Spalten. */
    private const FILE_COLUMNS = [
        'vehiclebrand' => ['image'],
        'vehicleseries' => ['image'],
        'vehiclemodel' => ['image'],
        'vehicleengine' => ['image', 'glb_model'],
        'vehiclestage' => ['images', 'icon', 'dyno_chart'],
        'domain_model_ecu' => ['image'],
        'domain_model_ecuoption' => ['icon', 'image', 'images'],
        'gearbox' => ['images', 'icon'],
    ];

    public function __construct(
        private readonly Connection $connection,
        private readonly MeilisearchClient $meilisearch,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    private const P = 'tx_chiptuningdatabase_';

    /**
     * Zeigt, was beim Löschen entfernt würde (Dry-Run). Verändert nichts.
     *
     * @return array{counts: array<string, int>, blockers: array<string, int>}
     */
    public function preview(VehicleDataPool $pool): array
    {
        $poolId = $this->requireId($pool);
        $p = self::P;

        $count = fn (string $sql): int => (int) $this->connection->fetchOne($sql, [$poolId]);
        $engineIds = "SELECT uid FROM {$p}vehicleengine WHERE vehicle_data_pool = ?";
        $ecuIds = "SELECT uid FROM {$p}domain_model_ecu WHERE vehicle_data_pool = ?";

        $counts = [
            'Marken' => $count("SELECT COUNT(*) FROM {$p}vehiclebrand WHERE vehicle_data_pool = ?"),
            'Serien' => $count("SELECT COUNT(*) FROM {$p}vehicleseries WHERE vehicle_data_pool = ?"),
            'Modelle' => $count("SELECT COUNT(*) FROM {$p}vehiclemodel WHERE vehicle_data_pool = ?"),
            'Motoren' => $count("SELECT COUNT(*) FROM {$p}vehicleengine WHERE vehicle_data_pool = ?"),
            'Stages' => $count("SELECT COUNT(*) FROM {$p}vehiclestage WHERE vehicle_data_pool = ?"),
            'ECUs' => $count("SELECT COUNT(*) FROM {$p}domain_model_ecu WHERE vehicle_data_pool = ?"),
            'ECU-Optionen' => $count("SELECT COUNT(*) FROM {$p}domain_model_ecuoption WHERE vehicle_data_pool = ?"),
            'Getriebe' => $count("SELECT COUNT(*) FROM {$p}gearbox WHERE vehicle_data_pool = ?"),
            'Scraper-Logs' => $count('SELECT COUNT(*) FROM scraper_import_log WHERE vehicle_data_pool = ?'),
            'Frontend-Settings' => $count("SELECT COUNT(*) FROM {$p}vehicle_frontend_settings WHERE vehicle_data_pool = ?"),
            'Wissenseinträge-Verknüpfungen' => $count("SELECT COUNT(*) FROM knowledge_entry_vehicle_engine WHERE vehicle_engine_uid IN ({$engineIds})"),
            'Batch-Job-Items' => $count("SELECT COUNT(*) FROM brand_assistant_batch_job_item WHERE vehicle_engine_id IN ({$engineIds})"),
            'Einbauhinweis-ECU-Verknüpfungen' => $count("SELECT COUNT(*) FROM {$p}einbau_hinweis_active_ecu_mm WHERE ecu_id IN ({$ecuIds})"),
            'Tool-Einträge (ECU)' => $count("SELECT COUNT(*) FROM tfd_ecu_tool_entry WHERE ecu_id IN ({$ecuIds})"),
        ];

        $blockers = [
            'Portale' => $count('SELECT COUNT(*) FROM portal WHERE vehicle_data_pool_id = ?'),
            'Website-Widgets' => $count('SELECT COUNT(*) FROM website_widget_config WHERE vehicle_data_pool = ?'),
            'Chiptuning-Widgets' => $count('SELECT COUNT(*) FROM chiptuning_widget_config WHERE vehicle_data_pool = ?'),
            'Kontexte (Default-Pool)' => $count("SELECT COUNT(*) FROM {$p}vehicle_data_context WHERE default_vehicle_data_pool = ?"),
            'Kontexte (erlaubt)' => $count("SELECT COUNT(*) FROM {$p}vehicle_data_context_pool_mm WHERE uid_foreign = ?"),
        ];

        return ['counts' => $counts, 'blockers' => array_filter($blockers)];
    }

    private function requireId(VehicleDataPool $pool): int
    {
        $poolId = $pool->getId();
        if (null === $poolId) {
            throw new \InvalidArgumentException('Only persisted pools can be purged.');
        }

        return $poolId;
    }

    /**
     * @return array{backup: string, files: int, meili: list<string>}
     */
    public function purge(VehicleDataPool $pool, bool $force = false): array
    {
        $poolId = $this->requireId($pool);
        $poolKey = $pool->getPoolKey();

        $blockers = $this->preview($pool)['blockers'];
        if (!$force && [] !== $blockers) {
            $parts = [];
            foreach ($blockers as $label => $n) {
                $parts[] = sprintf('%s: %d', $label, $n);
            }
            throw new \RuntimeException('Pool wird noch verwendet (' . implode(', ', $parts) . '). Erst Zuordnungen lösen.');
        }

        $backup = $this->backup($poolId, $poolKey);
        $fileCandidates = $this->collectFileCandidates($poolId);

        $this->connection->beginTransaction();
        try {
            $this->cleanupContexts($poolId);
            $this->cleanupAssociations($poolId);
            $this->cleanupEntities($poolId);

            $this->connection->executeStatement('DELETE FROM tx_chiptuningdatabase_vehicle_data_pool WHERE uid = ?', [$poolId]);

            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();
            throw new \RuntimeException(sprintf('Unable to purge pool %d: %s (Backup: %s)', $poolId, $exception->getMessage(), $backup), 0, $exception);
        }

        return [
            'backup' => $backup,
            'files' => $this->deleteUnreferencedFiles($fileCandidates),
            'meili' => $this->cleanupSearchIndex($poolKey),
        ];
    }

    /**
     * Schreibt alle zu löschenden Zeilen als SQL (gzip) nach var/pool-backups/.
     */
    public function backup(int $poolId, string $poolKey): string
    {
        $dir = $this->projectDir . '/var/pool-backups';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Backup-Verzeichnis nicht anlegbar: ' . $dir);
        }
        $file = sprintf('%s/pool-%s-%s.sql.gz', $dir, preg_replace('/[^a-z0-9_-]/i', '_', $poolKey), date('Ymd-His'));
        $gz = gzopen($file, 'wb9');
        if (false === $gz) {
            throw new \RuntimeException('Backup-Datei nicht schreibbar: ' . $file);
        }

        $p = self::P;
        $eng = "(SELECT uid FROM {$p}vehicleengine WHERE vehicle_data_pool = ?)";
        $ecu = "(SELECT uid FROM {$p}domain_model_ecu WHERE vehicle_data_pool = ?)";
        $opt = "(SELECT uid FROM {$p}domain_model_ecuoption WHERE vehicle_data_pool = ?)";
        $gb = "(SELECT uid FROM {$p}gearbox WHERE vehicle_data_pool = ?)";
        $entry = "(SELECT id FROM tfd_ecu_tool_entry WHERE ecu_id IN {$ecu})";

        $dumps = [
            [$p . 'vehicle_data_pool', 'uid = ?'],
            [$p . 'vehicle_data_pool_type_mm', 'uid_local = ?'],
            [$p . 'vehicle_data_context_pool_mm', 'uid_foreign = ?'],
            [$p . 'vehicle_frontend_settings', 'vehicle_data_pool = ?'],
            ['scraper_import_log', 'vehicle_data_pool = ?'],
            [$p . 'vehiclebrand', 'vehicle_data_pool = ?'],
            [$p . 'vehicleseries', 'vehicle_data_pool = ?'],
            [$p . 'vehiclemodel', 'vehicle_data_pool = ?'],
            [$p . 'vehicleengine', 'vehicle_data_pool = ?'],
            [$p . 'vehiclestage', 'vehicle_data_pool = ?'],
            [$p . 'domain_model_ecu', 'vehicle_data_pool = ?'],
            [$p . 'domain_model_ecuoption', 'vehicle_data_pool = ?'],
            [$p . 'gearbox', 'vehicle_data_pool = ?'],
            [$p . 'domain_model_vehicleengine_ecu_mm', "uid_local IN {$eng} OR uid_foreign IN {$ecu}", 2],
            [$p . 'domain_model_vehicleengine_gearbox_mm', "uid_local IN {$eng} OR uid_foreign IN {$gb}", 2],
            [$p . 'gearbox_ecu_mm', "uid_local IN {$gb} OR uid_foreign IN {$ecu}", 2],
            [$p . 'ecuoption_ecu_mm', "uid_local IN {$opt} OR uid_foreign IN {$ecu}", 2],
            [$p . 'vehicleengine_ecuoption_mm', "uid_local IN {$eng} OR uid_foreign IN {$opt}", 2],
            [$p . 'domain_model_ecu_toolmethode_mm', "uid_local IN {$ecu}"],
            [$p . 'einbau_hinweis_active_ecu_mm', "ecu_id IN {$ecu}"],
            ['tfd_ecu_tool_entry_methode_mm', "entry_id IN {$entry}"],
            ['tfd_ecu_tool_entry', "ecu_id IN {$ecu}"],
            ['knowledge_entry_vehicle_engine', "vehicle_engine_uid IN {$eng}"],
            ['brand_assistant_batch_job_item', "vehicle_engine_id IN {$eng}"],
        ];

        try {
            gzwrite($gz, sprintf("-- Backup Datenpool %s (uid %d) vom %s\nSET FOREIGN_KEY_CHECKS=0;\n", $poolKey, $poolId, date('c')));
            $contexts = $this->connection->fetchFirstColumn("SELECT uid FROM {$p}vehicle_data_context WHERE default_vehicle_data_pool = ?", [$poolId]);
            if ([] !== $contexts) {
                gzwrite($gz, sprintf("-- Kontexte mit diesem Default-Pool (nur auf NULL gesetzt): %s\n", implode(',', $contexts)));
                foreach ($contexts as $contextId) {
                    gzwrite($gz, sprintf("-- Restore: UPDATE {$p}vehicle_data_context SET default_vehicle_data_pool = %d WHERE uid = %d;\n", $poolId, $contextId));
                }
            }
            foreach ($dumps as $dump) {
                $params = array_fill(0, $dump[2] ?? substr_count($dump[1], '?'), $poolId);
                $this->dumpTable($gz, $dump[0], $dump[1], $params);
            }
            gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            gzclose($gz);
        }

        return $file;
    }

    /**
     * @param resource $gz
     * @param list<int> $params
     */
    private function dumpTable($gz, string $table, string $where, array $params): void
    {
        $result = $this->connection->executeQuery("SELECT * FROM {$table} WHERE {$where}", $params);
        $columns = null;
        while (false !== ($row = $result->fetchAssociative())) {
            $columns ??= implode(', ', array_map(static fn (string $c): string => '`' . $c . '`', array_keys($row)));
            $values = implode(', ', array_map(fn ($v): string => null === $v ? 'NULL' : $this->connection->quote((string) $v), $row));
            gzwrite($gz, sprintf("INSERT INTO `%s` (%s) VALUES (%s);\n", $table, $columns, $values));
        }
    }

    /**
     * @return list<string> Relative Pfade (ohne führenden Slash) unterhalb von uploads/
     */
    private function collectFileCandidates(int $poolId): array
    {
        $found = [];
        foreach (self::FILE_COLUMNS as $table => $columns) {
            $sql = sprintf('SELECT %s FROM %s%s WHERE vehicle_data_pool = ?', implode(', ', $columns), self::P, $table);
            $result = $this->connection->executeQuery($sql, [$poolId]);
            while (false !== ($row = $result->fetchAssociative())) {
                foreach ($row as $value) {
                    foreach ($this->extractUploadPaths($value) as $path) {
                        $found[$path] = true;
                    }
                }
            }
        }

        return array_keys($found);
    }

    /**
     * @return list<string>
     */
    private function extractUploadPaths(mixed $value): array
    {
        if (!is_string($value) || '' === $value) {
            return [];
        }
        if (!preg_match_all('#uploads/[^\s"\'<>,;()\[\]\\\\]+#', $value, $m)) {
            return [];
        }

        return array_values(array_unique($m[0]));
    }

    /**
     * Löscht Dateien nur, wenn nach dem Löschen nichts anderes mehr darauf zeigt.
     *
     * @param list<string> $candidates
     */
    private function deleteUnreferencedFiles(array $candidates): int
    {
        $candidates = array_values(array_filter($candidates, static function (string $path): bool {
            foreach (self::PROTECTED_UPLOAD_DIRS as $dir) {
                if (str_starts_with($path, $dir)) {
                    return false;
                }
            }

            return !str_contains($path, '..');
        }));
        if ([] === $candidates) {
            return 0;
        }

        $referenced = [];
        $sources = [];
        foreach (self::FILE_COLUMNS as $table => $columns) {
            $sources[] = [self::P . $table, $columns];
        }
        $sources[] = [self::P . 'brand_master', ['image']];
        $sources[] = [self::P . 'vehicletype', ['image']];
        $sources[] = ['media_asset', ['file_path']];
        foreach ($sources as [$table, $columns]) {
            $result = $this->connection->executeQuery(sprintf('SELECT %s FROM %s', implode(', ', $columns), $table));
            while (false !== ($row = $result->fetchAssociative())) {
                foreach ($row as $value) {
                    foreach ($this->extractUploadPaths($value) as $path) {
                        $referenced[$path] = true;
                    }
                }
            }
        }

        $uploadsRoot = realpath($this->projectDir . '/public/uploads');
        $deleted = 0;
        foreach ($candidates as $path) {
            if (isset($referenced[$path])) {
                continue;
            }
            $full = realpath($this->projectDir . '/public/' . $path);
            if (false === $full || false === $uploadsRoot || !str_starts_with($full, $uploadsRoot . '/') || !is_file($full)) {
                continue;
            }
            if (@unlink($full)) {
                ++$deleted;
            }
        }

        return $deleted;
    }

    /**
     * @return list<string> Meldungen / Warnungen
     */
    private function cleanupSearchIndex(string $poolKey): array
    {
        $messages = [];
        $filter = sprintf('dataPoolKey = "%s"', addcslashes($poolKey, '"\\'));
        foreach (self::MEILI_INDICES as $index) {
            try {
                $task = $this->meilisearch->index($this->meiliPrefix() . $index)->deleteDocuments(['filter' => $filter]);
                $messages[] = sprintf('%s: Löschauftrag %s', $index, $task['taskUid'] ?? '?');
            } catch (\Throwable $e) {
                $messages[] = sprintf('%s: FEHLER %s (meili:import ausführen)', $index, $e->getMessage());
            }
        }

        return $messages;
    }

    private function meiliPrefix(): string
    {
        // identisch zu config/packages/meilisearch.yaml (prefix)
        return 'prod_';
    }

    private function cleanupContexts(int $poolId): void
    {
        $this->connection->executeStatement('UPDATE tx_chiptuningdatabase_vehicle_data_context SET default_vehicle_data_pool = NULL WHERE default_vehicle_data_pool = ?', [$poolId]);
        $this->connection->executeStatement('DELETE FROM tx_chiptuningdatabase_vehicle_data_context_pool_mm WHERE uid_foreign = ?', [$poolId]);
        $this->connection->executeStatement('DELETE FROM tx_chiptuningdatabase_vehicle_data_pool_type_mm WHERE uid_local = ?', [$poolId]);
    }

    private function cleanupAssociations(int $poolId): void
    {
        $statements = [
            'DELETE FROM scraper_import_log WHERE vehicle_data_pool = ?',
            'DELETE FROM knowledge_entry_vehicle_engine WHERE vehicle_engine_uid IN (SELECT uid FROM tx_chiptuningdatabase_vehicleengine WHERE vehicle_data_pool = ?)',
            'DELETE FROM brand_assistant_batch_job_item WHERE vehicle_engine_id IN (SELECT uid FROM tx_chiptuningdatabase_vehicleengine WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_vehicleengine_ecuoption_mm WHERE uid_local IN (SELECT uid FROM tx_chiptuningdatabase_vehicleengine WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_vehicleengine_ecuoption_mm WHERE uid_foreign IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecuoption WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_einbau_hinweis_active_ecu_mm WHERE ecu_id IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?)',
            'DELETE FROM tfd_ecu_tool_entry_methode_mm WHERE entry_id IN (SELECT id FROM tfd_ecu_tool_entry WHERE ecu_id IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?))',
            'DELETE FROM tfd_ecu_tool_entry WHERE ecu_id IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_vehicle_frontend_settings WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_domain_model_vehicleengine_ecu_mm WHERE uid_local IN (SELECT uid FROM tx_chiptuningdatabase_vehicleengine WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_domain_model_vehicleengine_ecu_mm WHERE uid_foreign IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_domain_model_vehicleengine_gearbox_mm WHERE uid_local IN (SELECT uid FROM tx_chiptuningdatabase_vehicleengine WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_domain_model_vehicleengine_gearbox_mm WHERE uid_foreign IN (SELECT uid FROM tx_chiptuningdatabase_gearbox WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_gearbox_ecu_mm WHERE uid_local IN (SELECT uid FROM tx_chiptuningdatabase_gearbox WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_gearbox_ecu_mm WHERE uid_foreign IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_ecuoption_ecu_mm WHERE uid_local IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecuoption WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_ecuoption_ecu_mm WHERE uid_foreign IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?)',
            'DELETE FROM tx_chiptuningdatabase_domain_model_ecu_toolmethode_mm WHERE uid_local IN (SELECT uid FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?)',
        ];

        foreach ($statements as $sql) {
            $this->connection->executeStatement($sql, [$poolId]);
        }
    }

    private function cleanupEntities(int $poolId): void
    {
        $statements = [
            'DELETE FROM tx_chiptuningdatabase_vehiclestage WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_vehicleengine WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_vehiclemodel WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_vehicleseries WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_vehiclebrand WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_domain_model_ecuoption WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_domain_model_ecu WHERE vehicle_data_pool = ?',
            'DELETE FROM tx_chiptuningdatabase_gearbox WHERE vehicle_data_pool = ?',
        ];

        foreach ($statements as $sql) {
            $this->connection->executeStatement($sql, [$poolId]);
        }
    }
}
