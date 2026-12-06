<?php

namespace App\Repository;

use App\Entity\Favorite;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Favorite>
 */
class FavoriteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Favorite::class);
    }

    /**
     * Favoris d'un utilisateur (films « à voir » d'abord, puis du plus récent au plus ancien).
     *
     * Le film et sa catégorie sont chargés dans la même requête SQL (pas de N+1 sur la page /favoris).
     *
     * @return Favorite[]
     */
    public function findForOwner(User $owner): array
    {
        return $this->createQueryBuilder('f')
            ->innerJoin('f.movie', 'm')
            ->addSelect('m')
            ->innerJoin('m.category', 'c')
            ->addSelect('c')
            ->andWhere('f.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('f.status', 'ASC')
            ->addOrderBy('f.addedAt', 'DESC')
            ->addOrderBy('f.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
