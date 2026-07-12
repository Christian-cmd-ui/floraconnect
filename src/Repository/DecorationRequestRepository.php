<?php

namespace App\Repository;

use App\Entity\DecorationRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DecorationRequest>
 */
class DecorationRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DecorationRequest::class);
    }

    /** @return DecorationRequest[] */
    public function findOpenRequests(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.status = :status')
            ->setParameter('status', DecorationRequest::STATUS_OPEN)
            ->orderBy('d.eventDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
