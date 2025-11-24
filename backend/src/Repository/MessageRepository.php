<?php

namespace App\Repository;

use App\Entity\Message;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Message>
 */
class MessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Message::class);
    }

    /**
     * Marque tous les messages d'une conversation comme lus
     */
    public function markAsRead(int $conversationId, int $userId): void
    {
        $messages = $this->createQueryBuilder('m')
            ->leftJoin('m.sender', 's')
            ->where('m.conversation = :conversation')
            ->andWhere('s.id != :userId')
            ->andWhere('m.read = false')
            ->setParameter('conversation', $conversationId)
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();

        $now = new \DateTimeImmutable();
        foreach ($messages as $message) {
            $message->setRead(true);
            $message->setReadAt($now);
        }
    }
}

