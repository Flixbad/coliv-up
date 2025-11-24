<?php

namespace App\Repository;

use App\Entity\Property;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Property>
 */
class PropertyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Property::class);
    }

    /**
     * @return list<Property>
     */
    public function search(?string $city = null, ?string $country = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.units', 'u')
            ->addSelect('u');

        if ($city) {
            $qb->andWhere('p.city LIKE :city')->setParameter('city', '%' . $city . '%');
        }

        if ($country) {
            $qb->andWhere('p.country = :country')->setParameter('country', $country);
        }

        return $qb
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

