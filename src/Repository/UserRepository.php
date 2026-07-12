<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Recherche de professionnels par type de compte, ville, et proximité (géolocalisation simple).
     * @return User[]
     */
    public function searchProfessionals(?string $type, ?string $city, ?float $lat, ?float $lng, ?float $radiusKm): array
    {
        $qb = $this->createQueryBuilder('u')
            ->andWhere('u.accountType != :client')
            ->setParameter('client', User::TYPE_CLIENT);

        if ($type) {
            $qb->andWhere('u.accountType = :type')->setParameter('type', $type);
        }
        if ($city) {
            $qb->andWhere('u.city LIKE :city')->setParameter('city', '%'.$city.'%');
        }

        $results = $qb->getQuery()->getResult();

        if ($lat !== null && $lng !== null && $radiusKm !== null) {
            $results = array_values(array_filter($results, function (User $u) use ($lat, $lng, $radiusKm) {
                if ($u->getLatitude() === null || $u->getLongitude() === null) {
                    return false;
                }
                return $this->haversineDistance($lat, $lng, $u->getLatitude(), $u->getLongitude()) <= $radiusKm;
            }));
        }

        return $results;
    }

    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
