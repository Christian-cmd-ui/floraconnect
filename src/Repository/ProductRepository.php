<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Recherche avancée : mot-clé, catégorie, prix min/max, ville du vendeur.
     * @return Product[]
     */
    public function search(?string $keyword, ?int $categoryId, ?float $minPrice, ?float $maxPrice, ?string $city): array
    {
        $qb = $this->createQueryBuilder('p')
            ->innerJoin('p.seller', 's')->addSelect('s')
            ->innerJoin('p.category', 'c')->addSelect('c')
            ->andWhere('p.isActive = true')
            ->orderBy('p.createdAt', 'DESC');

        if ($keyword) {
            $qb->andWhere('p.name LIKE :keyword OR p.description LIKE :keyword')
                ->setParameter('keyword', '%'.$keyword.'%');
        }
        if ($categoryId) {
            $qb->andWhere('c.id = :categoryId')->setParameter('categoryId', $categoryId);
        }
        if ($minPrice !== null) {
            $qb->andWhere('p.price >= :minPrice')->setParameter('minPrice', $minPrice);
        }
        if ($maxPrice !== null) {
            $qb->andWhere('p.price <= :maxPrice')->setParameter('maxPrice', $maxPrice);
        }
        if ($city) {
            $qb->andWhere('s.city LIKE :city')->setParameter('city', '%'.$city.'%');
        }

        return $qb->getQuery()->getResult();
    }

    /** @return Product[] */
    public function findLatest(int $limit = 8): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.isActive = true')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
