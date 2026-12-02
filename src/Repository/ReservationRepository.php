<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * @return list<Reservation>
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->innerJoin('r.event', 'e')->addSelect('e')
            ->where('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Reservation>
     */
    public function findForAdmin(?string $search = null, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->innerJoin('r.user', 'u')->addSelect('u')
            ->innerJoin('r.event', 'e')->addSelect('e')
            ->orderBy('r.createdAt', 'DESC');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('r.reference LIKE :q OR u.email LIKE :q OR u.fullName LIKE :q OR e.title LIKE :q')
                ->setParameter('q', '%' . trim($search) . '%');
        }

        if ($status !== null && $status !== '') {
            $qb->andWhere('r.status = :status')
                ->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getConfirmedRevenue(): float
    {
        $result = $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.totalAmount), 0)')
            ->where('r.status = :status')
            ->setParameter('status', Reservation::STATUS_CONFIRMED)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $result;
    }
}
