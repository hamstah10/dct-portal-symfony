<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HardwarePart;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HardwarePart>
 */
class HardwarePartRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HardwarePart::class);
    }
}
