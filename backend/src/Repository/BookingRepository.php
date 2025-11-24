<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Enum\BookingStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    public function overlaps(int $unitId, \DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        $qb = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.unit = :unit')
            ->andWhere('b.startDate < :end')
            ->andWhere('b.endDate > :start')
            ->setParameter('unit', $unitId)
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function overlapsConfirmed(int $unitId, \DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        $qb = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->andWhere('b.unit = :unit')
            ->andWhere('b.status = :status')
            ->andWhere('b.startDate < :end')
            ->andWhere('b.endDate > :start')
            ->setParameter('unit', $unitId)
            ->setParameter('status', BookingStatus::Confirmed)
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * @return list<Booking>
     */
    public function forUser(int $userId): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.unit', 'u')->addSelect('u')
            ->leftJoin('u.property', 'p')->addSelect('p')
            ->andWhere('b.tenant = :user')
            ->setParameter('user', $userId)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les demandes de réservation pour les propriétés d'un propriétaire
     * @return list<Booking>
     */
    public function forOwner(int $ownerId): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.unit', 'u')->addSelect('u')
            ->leftJoin('u.property', 'p')->addSelect('p')
            ->leftJoin('b.tenant', 't')->addSelect('t')
            ->andWhere('p.owner = :owner')
            ->setParameter('owner', $ownerId)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les réservations pour une unité spécifique
     * @return list<Booking>
     */
    public function forUnit(int $unitId): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.unit', 'u')->addSelect('u')
            ->leftJoin('u.property', 'p')->addSelect('p')
            ->leftJoin('b.tenant', 't')->addSelect('t')
            ->andWhere('b.unit = :unit')
            ->setParameter('unit', $unitId)
            ->orderBy('b.startDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

