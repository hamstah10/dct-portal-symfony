<?php

namespace App\Repository;

use App\Entity\VehicleDataContext;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @extends ServiceEntityRepository<VehicleDataContext>
 */
class VehicleDataContextRepository extends ServiceEntityRepository
{
    private const TOUCH_INTERVAL = 60;

    public function __construct(ManagerRegistry $registry, private readonly ?RequestStack $requestStack = null)
    {
        parent::__construct($registry, VehicleDataContext::class);
    }

    /**
     * Merkt sich Zeitpunkt und IP der letzten Nutzung (max. einmal pro Minute, ohne Flush des EntityManagers).
     */
    public function markUsed(?VehicleDataContext $context): ?VehicleDataContext
    {
        if (null === $context || null === $context->getId()) {
            return $context;
        }

        $now = new \DateTimeImmutable();
        $last = $context->getLastUsedAt();
        if (null !== $last && $now->getTimestamp() - $last->getTimestamp() < self::TOUCH_INTERVAL) {
            return $context;
        }

        $ip = $this->requestStack?->getCurrentRequest()?->getClientIp();
        try {
            $this->getEntityManager()->getConnection()->executeStatement(
                'UPDATE tx_chiptuningdatabase_vehicle_data_context SET last_used_at = ?, last_used_ip = ? WHERE uid = ? AND (last_used_at IS NULL OR last_used_at < ?)',
                [
                    $now->format('Y-m-d H:i:s'),
                    $ip,
                    $context->getId(),
                    $now->modify('-' . self::TOUCH_INTERVAL . ' seconds')->format('Y-m-d H:i:s'),
                ]
            );
            $context->setLastUsedAt($now)->setLastUsedIp($ip);
        } catch (\Throwable) {
            // Die Nutzungsanzeige darf nie eine API-Anfrage scheitern lassen.
        }

        return $context;
    }

    public function findActiveByContextKey(string $contextKey): ?VehicleDataContext
    {
        $normalized = trim($contextKey);
        if ('' === $normalized) {
            return null;
        }

        return $this->createQueryBuilder('c')
            ->andWhere('LOWER(c.contextKey) = :contextKey')
            ->andWhere('c.active = :active')
            ->setParameter('contextKey', strtolower($normalized))
            ->setParameter('active', true)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
