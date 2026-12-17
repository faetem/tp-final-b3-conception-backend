<?php

namespace App\Repository;

use App\Entity\Pilot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pilot>
 */
class PilotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pilot::class);
    }

    public function findPilotsTitulairesBySeason(int $season): array {
    $entityManager = $this->getEntityManager();

    $query = $entityManager->createQuery(
        'SELECT p, t
        FROM App\Entity\Pilot p
        INNER JOIN p.team t
        WHERE p.status = :status
        AND p.startDate <= :seasonEnd
        ORDER BY t.name ASC, p.lastName ASC'
    )
    ->setParameter('status', 'titulaire')
    ->setParameter('seasonEnd', new \DateTime(sprintf('%d-12-31', $season)));

    return $query->getResult();
    }

//    /**
//     * @return Pilot[] Returns an array of Pilot objects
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

//    public function findOneBySomeField($value): ?Pilot
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
