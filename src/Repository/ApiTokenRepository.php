<?php

namespace App\Repository;

use App\Entity\ApiToken;
use App\Entity\Kunde;
use App\Entity\VehicleDataPool;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @extends ServiceEntityRepository<ApiToken>
 */
class ApiTokenRepository extends ServiceEntityRepository
{
    /** Mindestabstand zwischen zwei Schreibzugriffen pro Token (Sekunden). */
    private const TOUCH_INTERVAL = 60;

    public function __construct(ManagerRegistry $registry, private readonly ?RequestStack $requestStack = null)
    {
        parent::__construct($registry, ApiToken::class);
    }

    /**
     * Direkte Token-Lookups (findOneBy(['apiToken' => ...])) zählen ebenfalls als Nutzung.
     */
    public function findOneBy(array $criteria, ?array $orderBy = null): ?object
    {
        $result = parent::findOneBy($criteria, $orderBy);
        if (isset($criteria['apiToken'])) {
            $result = $this->markUsed($result instanceof ApiToken ? $result : null);
        }

        return $result;
    }

    /**
     * Merkt sich Zeitpunkt und IP der letzten Nutzung (max. einmal pro Minute und Token, ohne Flush des EntityManagers).
     */
    public function markUsed(?ApiToken $token): ?ApiToken
    {
        if (null === $token || null === $token->getId()) {
            return $token;
        }

        $now = new \DateTimeImmutable();
        $last = $token->getLastUsedAt();
        if (null !== $last && $now->getTimestamp() - $last->getTimestamp() < self::TOUCH_INTERVAL) {
            return $token;
        }

        $ip = $this->requestStack?->getCurrentRequest()?->getClientIp();
        try {
            $this->getEntityManager()->getConnection()->executeStatement(
                'UPDATE api_token SET last_used_at = ?, last_used_ip = ? WHERE id = ? AND (last_used_at IS NULL OR last_used_at < ?)',
                [
                    $now->format('Y-m-d H:i:s'),
                    $ip,
                    $token->getId(),
                    $now->modify('-' . self::TOUCH_INTERVAL . ' seconds')->format('Y-m-d H:i:s'),
                ]
            );
            // Der Datenkontext des Tokens gilt damit ebenfalls als benutzt.
            $this->getEntityManager()->getConnection()->executeStatement(
                'UPDATE tx_chiptuningdatabase_vehicle_data_context SET last_used_at = ?, last_used_ip = ? WHERE uid = (SELECT vehicle_data_context FROM api_token WHERE id = ?)',
                [$now->format('Y-m-d H:i:s'), $ip, $token->getId()]
            );
            $token->setLastUsedAt($now)->setLastUsedIp($ip);
        } catch (\Throwable) {
            // Die Nutzungsanzeige darf nie eine API-Anfrage scheitern lassen.
        }

        return $token;
    }

    public function findValidByToken(string $token, ?\DateTimeImmutable $reference = null): ?ApiToken
    {
        $normalizedToken = trim($token);
        if ('' === $normalizedToken) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->andWhere('t.apiToken = :token')
            ->andWhere('t.active = :active')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('token', $normalizedToken)
            ->setParameter('active', true)
            ->setParameter('reference', $reference)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findValidByTokenAndIdentifier(
        string $token,
        string $tokenIdentifier,
        ?\DateTimeImmutable $reference = null
    ): ?ApiToken {
        $normalizedToken = trim($token);
        $normalizedIdentifier = trim($tokenIdentifier);
        if ('' === $normalizedToken || '' === $normalizedIdentifier) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->andWhere('t.apiToken = :token')
            ->andWhere('t.tokenIdentifier = :tokenIdentifier')
            ->andWhere('t.active = :active')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('token', $normalizedToken)
            ->setParameter('tokenIdentifier', $normalizedIdentifier)
            ->setParameter('active', true)
            ->setParameter('reference', $reference)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findActiveByApplicationName(string $applicationName, ?\DateTimeImmutable $reference = null): ?ApiToken
    {
        $normalizedName = trim($applicationName);
        if ('' === $normalizedName) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->andWhere('LOWER(t.applicationName) = :name')
            ->andWhere('t.active = :active')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('name', strtolower($normalizedName))
            ->setParameter('active', true)
            ->setParameter('reference', $reference)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findLatestActiveForCustomer(Kunde $customer, ?\DateTimeImmutable $reference = null): ?ApiToken
    {
        $customerId = $customer->getId();
        if (null === $customerId) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->andWhere('t.kunde = :customer')
            ->andWhere('t.active = :active')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('customer', $customer)
            ->setParameter('active', true)
            ->setParameter('reference', $reference)
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findLatestActiveForCustomerAndPool(
        Kunde $customer,
        VehicleDataPool $vehicleDataPool,
        ?\DateTimeImmutable $reference = null
    ): ?ApiToken {
        $customerId = $customer->getId();
        $poolId = $vehicleDataPool->getId();
        if (null === $customerId || null === $poolId) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->innerJoin('t.vehicleDataContext', 'c')
            ->innerJoin('c.allowedDataPools', 'p')
            ->andWhere('t.kunde = :customer')
            ->andWhere('t.active = :active')
            ->andWhere('c.active = :contextActive')
            ->andWhere('p = :vehicleDataPool')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('customer', $customer)
            ->setParameter('vehicleDataPool', $vehicleDataPool)
            ->setParameter('active', true)
            ->setParameter('contextActive', true)
            ->setParameter('reference', $reference)
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findLatestActiveForCustomerAndPoolAllowingVehicleEditing(
        Kunde $customer,
        VehicleDataPool $vehicleDataPool,
        ?\DateTimeImmutable $reference = null
    ): ?ApiToken {
        $customerId = $customer->getId();
        $poolId = $vehicleDataPool->getId();
        if (null === $customerId || null === $poolId) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->innerJoin('t.vehicleDataContext', 'c')
            ->innerJoin('c.allowedDataPools', 'p')
            ->andWhere('t.kunde = :customer')
            ->andWhere('t.active = :active')
            ->andWhere('c.active = :contextActive')
            ->andWhere('c.allowVehicleEditing = :allowVehicleEditing')
            ->andWhere('p = :vehicleDataPool')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('customer', $customer)
            ->setParameter('vehicleDataPool', $vehicleDataPool)
            ->setParameter('active', true)
            ->setParameter('contextActive', true)
            ->setParameter('allowVehicleEditing', true)
            ->setParameter('reference', $reference)
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findLatestActiveGlobal(?\DateTimeImmutable $reference = null): ?ApiToken
    {
        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->andWhere('t.active = :active')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('active', true)
            ->setParameter('reference', $reference)
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findLatestActiveGlobalForPool(
        VehicleDataPool $vehicleDataPool,
        ?\DateTimeImmutable $reference = null
    ): ?ApiToken {
        $poolId = $vehicleDataPool->getId();
        if (null === $poolId) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->innerJoin('t.vehicleDataContext', 'c')
            ->innerJoin('c.allowedDataPools', 'p')
            ->andWhere('t.active = :active')
            ->andWhere('c.active = :contextActive')
            ->andWhere('p = :vehicleDataPool')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('vehicleDataPool', $vehicleDataPool)
            ->setParameter('active', true)
            ->setParameter('contextActive', true)
            ->setParameter('reference', $reference)
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }

    public function findLatestActiveGlobalForPoolAllowingVehicleEditing(
        VehicleDataPool $vehicleDataPool,
        ?\DateTimeImmutable $reference = null
    ): ?ApiToken {
        $poolId = $vehicleDataPool->getId();
        if (null === $poolId) {
            return null;
        }

        $reference ??= new \DateTimeImmutable();

        return $this->markUsed($this->createQueryBuilder('t')
            ->innerJoin('t.vehicleDataContext', 'c')
            ->innerJoin('c.allowedDataPools', 'p')
            ->andWhere('t.active = :active')
            ->andWhere('c.active = :contextActive')
            ->andWhere('c.allowVehicleEditing = :allowVehicleEditing')
            ->andWhere('p = :vehicleDataPool')
            ->andWhere('t.gueltigBis IS NULL OR t.gueltigBis >= :reference')
            ->setParameter('vehicleDataPool', $vehicleDataPool)
            ->setParameter('active', true)
            ->setParameter('contextActive', true)
            ->setParameter('allowVehicleEditing', true)
            ->setParameter('reference', $reference)
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult());
    }
}
