<?php

declare(strict_types=1);

namespace App\Portals\SuperadminPortal\Controller;

use App\Brand\Common\Context\SystemType;
use App\Brand\Common\Portal\PortalRuntimeResolver;
use App\Entity\Portal;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Datenbestände der eigenen Fahrzeugdatenbank je Datenpool und Fahrzeugtyp.
 * Liefert dieselbe Struktur wie die Scraper-Daten (ScraperDataController), damit das Frontend dieselbe Ansicht nutzen kann.
 * Ebenen-Zuordnung wie beim Import: Baureihe = Scraper-Modell, Modell = Scraper-Version.
 */
final class DatabaseInventoryController extends AbstractController
{
    private const TABLE_PREFIX = 'tx_chiptuningdatabase_';

    private const CACHE_TTL = 600;

    /** Dyno-Kurve zählt, wenn Original-, Tuning- oder Stage-Kurve Leistung oder Drehmoment enthält. */
    private const HAS_DYNO_SQL = <<<SQL
        (s.dyno_chart IS NOT NULL AND TRIM(s.dyno_chart) <> '' AND JSON_VALID(s.dyno_chart) AND (
            JSON_EXTRACT(s.dyno_chart, '$.original.power') IS NOT NULL OR JSON_EXTRACT(s.dyno_chart, '$.original.torque') IS NOT NULL
            OR JSON_EXTRACT(s.dyno_chart, '$.tuned.power') IS NOT NULL OR JSON_EXTRACT(s.dyno_chart, '$.tuned.torque') IS NOT NULL
            OR JSON_EXTRACT(s.dyno_chart, '$.stage.power') IS NOT NULL OR JSON_EXTRACT(s.dyno_chart, '$.stage.torque') IS NOT NULL
        ))
        SQL;

    private const STAGE_NAME_SQL = "REPLACE(LOWER(s.name), ' ', '')";

    public function __construct(
        private readonly PortalRuntimeResolver $portalRuntimeResolver,
        private readonly Connection $connection,
        private readonly CacheInterface $cache,
    ) {
    }

    /** Datenbestände mit den Fahrzeugtypen, die darin Marken haben. */
    #[Route('/operations-api/db-inventory/pools', name: 'superadmin_portal_db_inventory_pools', methods: ['GET'])]
    public function pools(Request $request): JsonResponse
    {
        $this->assertAccess($request);
        $p = self::TABLE_PREFIX;

        $pools = $this->connection->fetchAllAssociative("SELECT uid, pool_key, name, active FROM {$p}vehicle_data_pool ORDER BY active DESC, name");
        $types = $this->connection->fetchAllAssociative(
            <<<SQL
            SELECT b.vehicle_data_pool AS pool_uid, t.uid, t.name, t.sorting, COUNT(*) AS brands
            FROM {$p}vehiclebrand b
            JOIN {$p}vehicletype t ON t.uid = b.relation_to_vehicletype AND t.active = 1
            WHERE b.active = 1
            GROUP BY b.vehicle_data_pool, t.uid, t.name, t.sorting
            ORDER BY t.sorting, t.name
            SQL,
        );

        $typesByPool = [];
        foreach ($types as $type) {
            $typesByPool[(int) $type['pool_uid']][] = ['id' => (int) $type['uid'], 'name' => (string) $type['name'], 'brand_count' => (int) $type['brands']];
        }

        return $this->json(['data' => array_map(static fn (array $pool): array => [
            'key' => (string) $pool['pool_key'],
            'name' => (string) $pool['name'],
            'active' => (bool) $pool['active'],
            'types' => $typesByPool[(int) $pool['uid']] ?? [],
        ], $pools)]);
    }

    #[Route('/operations-api/db-inventory', name: 'superadmin_portal_db_inventory', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $this->assertAccess($request);
        [$poolKey, $typeId] = $this->readPoolAndType($request);

        $cacheKey = sprintf('superadmin_db_inventory_%s_%d', $poolKey, $typeId);
        if ($request->query->getBoolean('refresh')) {
            $this->cache->delete($cacheKey);
        }

        $data = $this->cache->get($cacheKey, function (ItemInterface $item) use ($poolKey, $typeId): array {
            $item->expiresAfter(self::CACHE_TTL);

            return $this->buildIndex($poolKey, $typeId);
        });

        return $this->json(['data' => $data]);
    }

    #[Route('/operations-api/db-inventory/brand/{uid}', name: 'superadmin_portal_db_inventory_brand', requirements: ['uid' => '\d+'], methods: ['GET'])]
    public function brand(Request $request, int $uid): JsonResponse
    {
        $this->assertAccess($request);
        $poolKey = $this->readPool($request);

        return $this->json(['data' => $this->buildBrand($poolKey, $uid)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildIndex(string $poolKey, int $typeId): array
    {
        $p = self::TABLE_PREFIX;
        $params = ['poolKey' => $poolKey, 'typeId' => $typeId];
        $poolSql = "(SELECT pool.uid FROM {$p}vehicle_data_pool pool WHERE pool.pool_key = :poolKey)";
        $typeName = (string) $this->connection->fetchOne("SELECT name FROM {$p}vehicletype WHERE uid = :typeId", ['typeId' => $typeId]);

        $brands = $this->connection->fetchAllAssociative(
            <<<SQL
            SELECT b.uid, b.name, COALESCE(NULLIF(ma.file_path, ''), b.image) AS logo
            FROM {$p}vehiclebrand b
            LEFT JOIN media_asset ma ON ma.id = b.image_media_asset
            WHERE b.active = 1 AND b.vehicle_data_pool = {$poolSql} AND b.relation_to_vehicletype = :typeId
            ORDER BY b.name
            SQL,
            $params,
        );

        // Baureihen und Modelle je Marke (jeweils aktiv und im selben Pool).
        $seriesCounts = $this->countByBrand(
            "SELECT sr.relation_to_vehiclebrand AS brand_uid, COUNT(*) AS n FROM {$p}vehicleseries sr
             JOIN {$p}vehiclebrand b ON b.uid = sr.relation_to_vehiclebrand
             WHERE sr.active = 1 AND sr.vehicle_data_pool = {$poolSql} AND b.active = 1 AND b.vehicle_data_pool = {$poolSql} AND b.relation_to_vehicletype = :typeId
             GROUP BY sr.relation_to_vehiclebrand",
            $params,
        );
        $modelCounts = $this->countByBrand(
            "SELECT sr.relation_to_vehiclebrand AS brand_uid, COUNT(*) AS n FROM {$p}vehiclemodel m
             JOIN {$p}vehicleseries sr ON sr.uid = m.relation_to_vehicleseries AND sr.active = 1
             JOIN {$p}vehiclebrand b ON b.uid = sr.relation_to_vehiclebrand
             WHERE m.active = 1 AND m.vehicle_data_pool = {$poolSql} AND b.active = 1 AND b.vehicle_data_pool = {$poolSql} AND b.relation_to_vehicletype = :typeId
             GROUP BY sr.relation_to_vehiclebrand",
            $params,
        );

        // Motoren mit Kennzahlen; Stages, Steuergeräte, Optionen und Tools als Teilabfragen je Motor.
        $hasDyno = self::HAS_DYNO_SQL;
        $stageName = self::STAGE_NAME_SQL;
        $engines = $this->connection->fetchAllAssociative(
            <<<SQL
            SELECT e.uid, sr.relation_to_vehiclebrand AS brand_uid,
                   COALESCE(st.stages, 0) AS stages, COALESCE(st.dyno_stage1, 0) AS dyno_stage1, COALESCE(st.dyno_stage2, 0) AS dyno_stage2,
                   COALESCE(ec.ecus, 0) AS ecus, COALESCE(op.options, 0) AS options, COALESCE(tl.tools, 0) AS tools
            FROM {$p}vehicleengine e
            JOIN {$p}vehiclemodel m ON m.uid = e.relation_to_vehiclemodel AND m.active = 1
            JOIN {$p}vehicleseries sr ON sr.uid = m.relation_to_vehicleseries AND sr.active = 1
            JOIN {$p}vehiclebrand b ON b.uid = sr.relation_to_vehiclebrand AND b.active = 1
            LEFT JOIN (
                SELECT s.relation_to_vehicleengine AS engine_uid, COUNT(*) AS stages,
                       MAX(CASE WHEN {$stageName} = 'stage1' AND {$hasDyno} THEN 1 ELSE 0 END) AS dyno_stage1,
                       MAX(CASE WHEN {$stageName} = 'stage2' AND {$hasDyno} THEN 1 ELSE 0 END) AS dyno_stage2
                FROM {$p}vehiclestage s
                WHERE s.active = 1 AND s.vehicle_data_pool = {$poolSql}
                GROUP BY s.relation_to_vehicleengine
            ) st ON st.engine_uid = e.uid
            LEFT JOIN (
                SELECT uid_local AS engine_uid, COUNT(*) AS ecus FROM {$p}domain_model_vehicleengine_ecu_mm GROUP BY uid_local
            ) ec ON ec.engine_uid = e.uid
            LEFT JOIN (
                SELECT em.uid_local AS engine_uid, COUNT(DISTINCT om.uid_foreign) AS options
                FROM {$p}domain_model_vehicleengine_ecu_mm em
                JOIN {$p}ecuoption_ecu_mm om ON om.uid_local = em.uid_foreign
                GROUP BY em.uid_local
            ) op ON op.engine_uid = e.uid
            LEFT JOIN (
                SELECT em.uid_local AS engine_uid, COUNT(te.id) AS tools
                FROM {$p}domain_model_vehicleengine_ecu_mm em
                JOIN tfd_ecu_tool_entry te ON te.ecu_id = em.uid_foreign
                GROUP BY em.uid_local
            ) tl ON tl.engine_uid = e.uid
            WHERE e.active = 1 AND e.vehicle_data_pool = {$poolSql} AND b.vehicle_data_pool = {$poolSql} AND b.relation_to_vehicletype = :typeId
            SQL,
            $params,
        );

        $perBrand = [];
        $totals = ['engines' => 0, 'stages' => 0, 'ecus' => 0, 'options' => 0, 'with_stages' => 0, 'with_options' => 0, 'with_ecus' => 0, 'with_tools' => 0, 'dyno1' => 0, 'dyno2' => 0];
        foreach ($engines as $engine) {
            $brandUid = (int) $engine['brand_uid'];
            $perBrand[$brandUid] ??= ['engines' => 0, 'stages' => 0, 'ecus' => 0, 'options' => 0];
            ++$perBrand[$brandUid]['engines'];
            $perBrand[$brandUid]['stages'] += (int) $engine['stages'];
            $perBrand[$brandUid]['ecus'] += (int) $engine['ecus'];
            $perBrand[$brandUid]['options'] += (int) $engine['options'];

            ++$totals['engines'];
            $totals['stages'] += (int) $engine['stages'];
            $totals['ecus'] += (int) $engine['ecus'];
            $totals['options'] += (int) $engine['options'];
            $totals['with_stages'] += (int) $engine['stages'] > 0 ? 1 : 0;
            $totals['with_options'] += (int) $engine['options'] > 0 ? 1 : 0;
            $totals['with_ecus'] += (int) $engine['ecus'] > 0 ? 1 : 0;
            $totals['with_tools'] += (int) $engine['tools'] > 0 ? 1 : 0;
            $totals['dyno1'] += (int) $engine['dyno_stage1'];
            $totals['dyno2'] += (int) $engine['dyno_stage2'];
        }

        $pct = static fn (int $part): float => $totals['engines'] > 0 ? round($part / $totals['engines'] * 100, 1) : 0.0;
        $dyno = static fn (int $count): array => ['count' => $count, 'missing' => $totals['engines'] - $count, 'pct' => $pct($count)];

        $brandRows = array_map(static function (array $brand) use ($seriesCounts, $modelCounts, $perBrand): array {
            $uid = (int) $brand['uid'];
            $agg = $perBrand[$uid] ?? ['engines' => 0, 'stages' => 0, 'ecus' => 0, 'options' => 0];

            return [
                'slug' => (string) $uid,
                'name' => (string) $brand['name'],
                'logo' => '' !== (string) $brand['logo'] ? (string) $brand['logo'] : null,
                'model_count' => $seriesCounts[$uid] ?? 0,
                'version_count' => $modelCounts[$uid] ?? 0,
                'engine_count' => $agg['engines'],
                'controller_count' => $agg['ecus'],
                'option_count' => $agg['options'],
                'stage_count' => $agg['stages'],
            ];
        }, $brands);

        $now = (new \DateTimeImmutable())->format(\DATE_ATOM);

        return [
            'schema' => 1,
            'source' => sprintf('Datenbank %s · %s', $poolKey, $typeName),
            'generated_at' => $now,
            'brand_count' => \count($brandRows),
            'totals' => [
                'model_count' => array_sum(array_column($brandRows, 'model_count')),
                'version_count' => array_sum(array_column($brandRows, 'version_count')),
                'engine_count' => $totals['engines'],
                'controller_count' => $totals['ecus'],
                'option_count' => $totals['options'],
                'stage_count' => $totals['stages'],
            ],
            'stats' => [
                'power_ps' => null,
                'torque_nm' => null,
                'stage_gain_ps' => null,
                'stage_gain_nm' => null,
                'coverage' => [
                    'engines' => $totals['engines'],
                    'with_stages_pct' => $pct($totals['with_stages']),
                    'with_options_pct' => $pct($totals['with_options']),
                    'with_controllers_pct' => $pct($totals['with_ecus']),
                    'with_tools_pct' => $pct($totals['with_tools']),
                    'checked_pct' => 0.0,
                ],
                'dyno_charts' => ['engines' => $totals['engines'], 'stage_1' => $dyno($totals['dyno1']), 'stage_2' => $dyno($totals['dyno2'])],
            ],
            'runs' => [],
            'date_from' => $now,
            'date_to' => $now,
            'brands' => $brandRows,
        ];
    }

    /**
     * Baum einer Marke im Format der Scraper-Marke: Baureihen → Modelle → Motoren mit Stages, Steuergeräten und Optionen.
     *
     * @return array<string, mixed>
     */
    private function buildBrand(string $poolKey, int $brandUid): array
    {
        $p = self::TABLE_PREFIX;
        $poolSql = "(SELECT pool.uid FROM {$p}vehicle_data_pool pool WHERE pool.pool_key = :poolKey)";
        $params = ['poolKey' => $poolKey, 'brandUid' => $brandUid];

        $brand = $this->connection->fetchAssociative(
            "SELECT b.uid, b.name, COALESCE(NULLIF(ma.file_path, ''), b.image) AS logo FROM {$p}vehiclebrand b LEFT JOIN media_asset ma ON ma.id = b.image_media_asset WHERE b.uid = :brandUid",
            ['brandUid' => $brandUid],
        );
        if (false === $brand) {
            throw new NotFoundHttpException('Marke nicht gefunden.');
        }

        $rows = $this->connection->fetchAllAssociative(
            <<<SQL
            SELECT sr.uid AS series_uid, sr.name AS series_name, sr.image AS series_image,
                   m.uid AS model_uid, m.name AS model_name,
                   e.uid AS engine_uid, e.name AS engine_name, e.fuel, e.horsepower, e.torque
            FROM {$p}vehicleseries sr
            LEFT JOIN {$p}vehiclemodel m ON m.relation_to_vehicleseries = sr.uid AND m.active = 1 AND m.vehicle_data_pool = {$poolSql}
            LEFT JOIN {$p}vehicleengine e ON e.relation_to_vehiclemodel = m.uid AND e.active = 1 AND e.vehicle_data_pool = {$poolSql}
            WHERE sr.relation_to_vehiclebrand = :brandUid AND sr.active = 1 AND sr.vehicle_data_pool = {$poolSql}
            ORDER BY sr.name, m.name, e.name
            SQL,
            $params,
        );

        $engineUids = array_values(array_unique(array_filter(array_map(static fn (array $r): int => (int) $r['engine_uid'], $rows))));
        $stages = [];
        $controllers = [];
        $options = [];
        if ([] !== $engineUids) {
            $listParams = ['ids' => $engineUids, 'poolKey' => $poolKey];
            $listTypes = ['ids' => ArrayParameterType::INTEGER];

            foreach ($this->connection->fetchAllAssociative(
                "SELECT s.uid, s.relation_to_vehicleengine AS engine_uid, s.name, s.hp, s.nm FROM {$p}vehiclestage s
                 WHERE s.active = 1 AND s.vehicle_data_pool = {$poolSql} AND s.relation_to_vehicleengine IN (:ids) ORDER BY s.name",
                $listParams,
                $listTypes,
            ) as $stage) {
                $stages[(int) $stage['engine_uid']][] = [
                    'slug' => (string) $stage['uid'],
                    'name' => (string) $stage['name'],
                    'power_ps' => null !== $stage['hp'] ? (int) $stage['hp'] : null,
                    'torque_nm' => null !== $stage['nm'] ? (int) $stage['nm'] : null,
                ];
            }

            // Steuergeräte je Motor, gruppiert nach ECU-Hersteller; Tools als „Hersteller Tool“.
            $ecuRows = $this->connection->fetchAllAssociative(
                "SELECT em.uid_local AS engine_uid, ecu.uid AS ecu_uid, ecu.name AS ecu_name, COALESCE(ecu.control_unit_kind, ecu.type, '') AS ecu_type,
                        COALESCE(man.name, 'Unbekannt') AS manufacturer,
                        TRIM(CONCAT(COALESCE(tm.name, ''), ' ', COALESCE(tool.name, ''))) AS tool_name
                 FROM {$p}domain_model_vehicleengine_ecu_mm em
                 JOIN {$p}domain_model_ecu ecu ON ecu.uid = em.uid_foreign
                 LEFT JOIN {$p}domain_model_ecumanufacturer man ON man.uid = ecu.manufacturer
                 LEFT JOIN tfd_ecu_tool_entry te ON te.ecu_id = ecu.uid
                 LEFT JOIN tfd_tool tool ON tool.id = te.tool_id
                 LEFT JOIN {$p}domain_model_toolmanufacturer tm ON tm.uid = te.tool_manufacturer_id
                 WHERE em.uid_local IN (:ids)
                 ORDER BY manufacturer, ecu.name, te.position",
                ['ids' => $engineUids],
                $listTypes,
            );
            $ecuItems = [];
            foreach ($ecuRows as $row) {
                $engine = (int) $row['engine_uid'];
                $manufacturer = (string) $row['manufacturer'];
                $ecu = (int) $row['ecu_uid'];
                $ecuItems[$engine][$manufacturer][$ecu] ??= ['model' => (string) $row['ecu_name'], 'ecu_type' => (string) $row['ecu_type'], 'tools' => []];
                $tool = (string) $row['tool_name'];
                if ('' !== $tool && !\in_array($tool, $ecuItems[$engine][$manufacturer][$ecu]['tools'], true)) {
                    $ecuItems[$engine][$manufacturer][$ecu]['tools'][] = $tool;
                }
            }
            foreach ($ecuItems as $engine => $byManufacturer) {
                foreach ($byManufacturer as $manufacturer => $items) {
                    $controllers[$engine][] = ['manufacturer' => $manufacturer, 'items' => array_values($items)];
                }
            }

            foreach ($this->connection->fetchAllAssociative(
                "SELECT DISTINCT em.uid_local AS engine_uid, o.name, COALESCE(o.description, '') AS description
                 FROM {$p}domain_model_vehicleengine_ecu_mm em
                 JOIN {$p}ecuoption_ecu_mm om ON om.uid_local = em.uid_foreign
                 JOIN {$p}domain_model_ecuoption o ON o.uid = om.uid_foreign
                 WHERE em.uid_local IN (:ids)
                 ORDER BY o.name",
                ['ids' => $engineUids],
                $listTypes,
            ) as $option) {
                $options[(int) $option['engine_uid']][] = ['name' => (string) $option['name'], 'description' => strip_tags((string) $option['description'])];
            }
        }

        $models = [];
        foreach ($rows as $row) {
            $seriesUid = (int) $row['series_uid'];
            $models[$seriesUid] ??= [
                'slug' => (string) $seriesUid,
                'name' => (string) $row['series_name'],
                'display_name' => null,
                'image' => $row['series_image'] ?: null,
                'url' => '',
                'version_count' => 0,
                'versions' => [],
            ];
            if (null === $row['model_uid']) {
                continue;
            }
            $modelUid = (int) $row['model_uid'];
            if (!isset($models[$seriesUid]['versions'][$modelUid])) {
                $models[$seriesUid]['versions'][$modelUid] = ['slug' => (string) $modelUid, 'name' => (string) $row['model_name'], 'display_name' => null, 'url' => '', 'engine_count' => 0, 'engines' => []];
                ++$models[$seriesUid]['version_count'];
            }
            if (null === $row['engine_uid']) {
                continue;
            }
            $engineUid = (int) $row['engine_uid'];
            $engineStages = $stages[$engineUid] ?? [];
            $models[$seriesUid]['versions'][$modelUid]['engines'][] = [
                'slug' => (string) $engineUid,
                'name' => (string) $row['engine_name'],
                'display_name' => null,
                'fuel_type' => $row['fuel'] ?: null,
                'url' => '',
                'original' => ['name' => 'Serie', 'power_ps' => null !== $row['horsepower'] ? (int) $row['horsepower'] : null, 'torque_nm' => null !== $row['torque'] ? (int) $row['torque'] : null],
                'controllers' => $controllers[$engineUid] ?? [],
                'options' => $options[$engineUid] ?? [],
                'stage_count' => \count($engineStages),
                'stages' => $engineStages,
            ];
            ++$models[$seriesUid]['versions'][$modelUid]['engine_count'];
        }

        $models = array_values(array_map(static function (array $model): array {
            $model['versions'] = array_values($model['versions']);

            return $model;
        }, $models));

        return [
            'brand_slug' => (string) $brand['uid'],
            'brand_name' => (string) $brand['name'],
            'brand_logo' => $brand['logo'] ?: null,
            'brand_url' => '',
            'model_count' => \count($models),
            'models' => $models,
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<int, int>
     */
    private function countByBrand(string $sql, array $params): array
    {
        $map = [];
        foreach ($this->connection->fetchAllAssociative($sql, $params) as $row) {
            $map[(int) $row['brand_uid']] = (int) $row['n'];
        }

        return $map;
    }

    private function readPool(Request $request): string
    {
        $poolKey = (string) $request->query->get('pool', '');
        if (1 !== preg_match('/^[a-z0-9_]+$/', $poolKey)) {
            throw new BadRequestHttpException('Ungültiger Datenpool.');
        }

        return $poolKey;
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function readPoolAndType(Request $request): array
    {
        $typeId = $request->query->getInt('type');
        if ($typeId <= 0) {
            throw new BadRequestHttpException('Ungültiger Fahrzeugtyp.');
        }

        return [$this->readPool($request), $typeId];
    }

    private function assertAccess(Request $request): void
    {
        $systemType = (string) $request->attributes->get('_brand_system_type', '');
        if (SystemType::SUPERADMIN === $systemType) {
            return;
        }

        $portal = $this->portalRuntimeResolver->requirePortalSystem($request);
        if ($portal->getPortalType() !== Portal::TYPE_SUPERADMIN_PORTAL) {
            throw new NotFoundHttpException('Superadmin operations API not available for this portal.');
        }
    }
}
