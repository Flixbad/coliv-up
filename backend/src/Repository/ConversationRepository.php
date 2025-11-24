<?php

namespace App\Repository;

use App\Entity\Conversation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Conversation>
 */
class ConversationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Conversation::class);
    }

    /**
     * Trouve ou crée une conversation entre deux utilisateurs
     */
    public function findOrCreate(User $user1, User $user2, ?\App\Entity\Property $property = null): Conversation
    {
        $conversation = $this->createQueryBuilder('c')
            ->where('(c.participant1 = :user1 AND c.participant2 = :user2)')
            ->orWhere('(c.participant1 = :user2 AND c.participant2 = :user1)')
            ->andWhere('c.archived = false')
            ->setParameter('user1', $user1)
            ->setParameter('user2', $user2)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$conversation) {
            $conversation = new Conversation();
            $conversation
                ->setParticipant1($user1)
                ->setParticipant2($user2)
                ->setProperty($property);
        }

        return $conversation;
    }

    /**
     * Récupère toutes les conversations d'un utilisateur
     * @return Conversation[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.messages', 'm')->addSelect('m')
            ->leftJoin('m.sender', 's')->addSelect('s')
            ->leftJoin('c.participant1', 'p1')->addSelect('p1')
            ->leftJoin('c.participant2', 'p2')->addSelect('p2')
            ->leftJoin('c.property', 'prop')->addSelect('prop')
            ->where('c.participant1 = :user OR c.participant2 = :user')
            ->andWhere('c.archived = false')
            ->setParameter('user', $user)
            ->orderBy('c.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}

