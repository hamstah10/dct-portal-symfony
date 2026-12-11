<?php

declare(strict_types=1);

namespace App\Portals\SuperadminPortal\Controller;

use App\Brand\Common\Context\SystemType;
use App\Brand\Common\Portal\PortalRuntimeResolver;
use App\Entity\Portal;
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
 * Datenqualität der Fahrzeugdatenbank: eine Zeile je aktivem Motor mit den Rohzahlen
 * (Stages, Dyno-Kurven, Steuergeräte, Tools), aus denen das Frontend die Lücken-Flags ableitet.
 */
final class DataQualityController extends AbstractController
{
    private const DEFAULT_POOL_KEY = 'tfd_voll';

    private const TABLE_PREFIX = 'tx_chiptuningdatabase_';

    private const CACHE_TTL = 600;

    public function __construct(
        private readonly PortalRuntimeResolver $portalRuntimeResolver,
        private readonly Connection $connection,
        private readonly CacheInterface $cache,
    ) {
    }

    #[Route('/operations-api/data-quality', name: 'superadmin_portal_data_quality', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $this->assertAccess($request);

        $poolKey = (string) $request->query->get('pool', self::DEFAULT_POOL_KEY);
        if (1 !== preg_match('/^[a-z0-9_]+$/', $poolKey)) {
            throw new BadRequestHttpException('Ungültiger Datenpool.');
        }

        $cacheKey = 'superadmin_data_quality_'.$poolKey;
        if ($request->query->getBoolean('refresh')) {
            $this->cache->delete($cacheKey);
        }

        $data = $this->cache->get($cacheKey, function (ItemInterface $item) use ($poolKey): array {
            $item->expiresAfter(self::CACHE_TTL);

            return $this->build($poolKey);
        });

        return $this->json(['data' => $data]);
    }

    /**
     * @return array{pool: string, generated_at: string, engines: list<array<string, mixed>>}
     */
    private function build(string $poolKey): array
    {
        $p = self::TABLE_PREFIX;
        $poolSql = "(SELECT pool.uid FROM {$p}vehicle_data_pool pool WHERE pool.pool_key = :poolKey)";
        $params = ['poolKey' => $poolKey];

        $engines = $this->connection->fetchAllAssociative(
            <<<SQL
            SELECT e.uid, t.name AS typ, b.name AS marke, sr.name AS baureihe, m.name AS modell, e.name AS motor,
                   e.horsepower, e.torque
            FROM {$p}vehicleengine e
            JOIN {$p}vehiclemodel m ON m.uid = e.relation_to_vehiclemodel AND m.active = 1
            JOIN {$p}vehicleseries sr ON sr.uid = m.relation_to_vehicleseries AND sr.active = 1
            JOIN {$p}vehiclebrand b ON b.uid = sr.relation_to_vehiclebrand AND b.active = 1
            JOIN {$p}vehicletype t ON t.uid = b.relation_to_vehicletype AND t.active = 1
            WHERE e.active = 1 AND e.vehicle_data_pool = {$poolSql}
            ORDER BY t.sorting, t.name, b.name, sr.name, m.name, e.name
            SQL,
            $params,
        );

        // Steuergeräte und Tool-Einträge je Motor (Tool-Einträge hängen an den Steuergeräten).
        $ecus = $this->connection->fetchAllAssociative(
            "SELECT mm.uid_local AS engine_uid, COUNT(*) AS n FROM {$p}domain_model_vehicleengine_ecu_mm mm GROUP BY mm.uid_local",
        );
        $tools = $this->connection->fetchAllAssociative(
            "SELECT mm.uid_local AS engine_uid, COUNT(te.id) AS n FROM {$p}domain_model_vehicleengine_ecu_mm mm JOIN tfd_ecu_tool_entry te ON te.ecu_id = mm.uid_foreign GROUP BY mm.uid_local",
        );
        $ecuMap = array_column($ecus, 'n', 'engine_uid');
        $toolMap = array_column($tools, 'n', 'engine_uid');

        // Stages je Motor serverseitig aggregieren. Dyno-Kurven über JSON-Extraktion erkennen
        // (Original-, Tuning- oder Stage-Kurve mit Leistung oder Drehmoment), damit die großen
        // dyno_chart-JSONs nicht in PHP geladen werden müssen.
        $stageAggs = $this->connection->fetchAllAssociative(
            <<<SQL
            SELECT s.relation_to_vehicleengine AS engine_uid,
                   COUNT(*) AS stages,
                   SUM(CASE WHEN REPLACE(LOWER(s.name), ' ', '') = 'stage1' THEN 1 ELSE 0 END) AS stage1,
                   SUM(CASE
                       WHEN s.dyno_chart IS NOT NULL
                        AND TRIM(s.dyno_chart) <> ''
                        AND JSON_VALID(s.dyno_chart)
                        AND (
                            JSON_EXTRACT(s.dyno_chart, '$.original.power') IS NOT NULL
                            OR JSON_EXTRACT(s.dyno_chart, '$.original.torque') IS NOT NULL
                            OR JSON_EXTRACT(s.dyno_chart, '$.tuned.power') IS NOT NULL
                            OR JSON_EXTRACT(s.dyno_chart, '$.tuned.torque') IS NOT NULL
                            OR JSON_EXTRACT(s.dyno_chart, '$.stage.power') IS NOT NULL
                            OR JSON_EXTRACT(s.dyno_chart, '$.stage.torque') IS NOT NULL
                        )
                       THEN 1 ELSE 0
                   END) AS dyno
            FROM {$p}vehiclestage s
            WHERE s.active = 1 AND s.vehicle_data_pool = {$poolSql}
            GROUP BY s.relation_to_vehicleengine
            SQL,
            $params,
        );
        $stageStats = [];
        foreach ($stageAggs as $row) {
            $stageStats[(int) $row['engine_uid']] = [
                'stages' => (int) $row['stages'],
                'stage1' => (int) $row['stage1'],
                'dyno' => (int) $row['dyno'],
            ];
        }

        $rows = [];
        foreach ($engines as $engine) {
            $uid = (int) $engine['uid'];
            $stat = $stageStats[$uid] ?? ['stages' => 0, 'stage1' => 0, 'dyno' => 0];
            $rows[] = [
                'id' => $uid,
                'typ' => (string) $engine['typ'],
                'marke' => (string) $engine['marke'],
                'baureihe' => (string) $engine['baureihe'],
                'modell' => (string) $engine['modell'],
                'motor' => (string) $engine['motor'],
                'ps' => (int) $engine['horsepower'],
                'nm' => (int) $engine['torque'],
                'stages' => $stat['stages'],
                'only_stage1' => $stat['stages'] > 0 && $stat['stage1'] === $stat['stages'],
                'dyno_stages' => $stat['dyno'],
                'ecus' => (int) ($ecuMap[$uid] ?? 0),
                'tools' => (int) ($toolMap[$uid] ?? 0),
            ];
        }

        return [
            'pool' => $poolKey,
            'generated_at' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            'engines' => $rows,
        ];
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
