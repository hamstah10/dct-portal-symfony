<?php

namespace App\Repository;

use App\Entity\Firma;
use App\Entity\ListmonkConnection;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ListmonkConnection>
 */
class ListmonkConnectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ListmonkConnection::class);
    }

    /**
     * @return ListmonkConnection[]
     */
    public function findAllWithFirma(): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('f')
            ->join('c.firma', 'f')
            ->orderBy('f.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByFirma(Firma $firma): ?ListmonkConnection
    {
        return $this->findOneBy(['firma' => $firma]);
    }
}
