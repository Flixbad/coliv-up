<?php

namespace App\Repository;

use App\Entity\Unit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Unit>
 */
class UnitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Unit::class);
    }

    /**
     * @return list<Unit>
     */
    public function availableForProperty(int $propertyId): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.property = :property')
            ->andWhere('u.status = :status')
            ->setParameter('property', $propertyId)
            ->setParameter('status', 'available')
            ->orderBy('u.monthlyRent', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

