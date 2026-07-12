<?php

namespace App\Repository;

use App\Entity\Message;
use App\Entity\User;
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

    /** @return Message[] */
    public function findConversation(User $a, User $b): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('(m.sender = :a AND m.recipient = :b) OR (m.sender = :b AND m.recipient = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Liste des contacts distincts avec le dernier message, pour la boite de reception.
     * @return array<int, array{contact: User, lastMessage: Message}>
     */
    public function findConversationsFor(User $user): array
    {
        $messages = $this->createQueryBuilder('m')
            ->andWhere('m.sender = :user OR m.recipient = :user')
            ->setParameter('user', $user)
            ->orderBy('m.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $conversations = [];
        foreach ($messages as $message) {
            $contact = $message->getSender() === $user ? $message->getRecipient() : $message->getSender();
            if (!isset($conversations[$contact->getId()])) {
                $conversations[$contact->getId()] = ['contact' => $contact, 'lastMessage' => $message];
            }
        }

        return array_values($conversations);
    }
}
