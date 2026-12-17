<?php

namespace App\Repository;

use App\Entity\PenaltyRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PenaltyRegistry>
 */
class PenaltyRegistryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PenaltyRegistry::class);
    }

    /**
     * Liste des infractions avec filtres optionnels.
     * Le filtre écurie renvoie les infractions de l'écurie ET de ses pilotes.
     *
     * @return PenaltyRegistry[]
     */
    public function findByFilters(?int $teamId, ?int $pilotId, ?\DateTime $date): array
    {
        $qb = $this->createQueryBuilder('r')
            ->addSelect('p', 't', 'pt')
            ->leftJoin('r.pilot', 'p')
            ->leftJoin('r.team', 't')
            ->leftJoin('p.team', 'pt')
            ->orderBy('r.date', 'DESC');

        if ($teamId !== null) {
            $qb->andWhere('t.id = :teamId OR pt.id = :teamId')
                ->setParameter('teamId', $teamId);
        }

        if ($pilotId !== null) {
            $qb->andWhere('p.id = :pilotId')
                ->setParameter('pilotId', $pilotId);
        }

        if ($date !== null) {
            $qb->andWhere('r.date = :date')
                ->setParameter('date', $date->format('Y-m-d'));
        }

        return $qb->getQuery()->getResult();
    }

//    /**
//     * @return PenaltyRegistry[] Returns an array of PenaltyRegistry objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?PenaltyRegistry
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
