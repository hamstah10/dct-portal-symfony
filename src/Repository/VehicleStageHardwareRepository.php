<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\VehicleStageHardware;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<VehicleStageHardware>
 */
class VehicleStageHardwareRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, VehicleStageHardware::class);
    }
}
