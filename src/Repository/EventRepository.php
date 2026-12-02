<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /**
     * Catalogue filtrable, triable et paginé des ateliers/événements.
     *
     * @return array{items: list<Event>, total: int, pages: int}
     */
    public function findCatalog(
        ?string $search = null,
        ?Category $category = null,
        ?string $format = null,
        ?string $pricing = null,
        ?string $availability = null,
        string $sort = 'date_asc',
        int $page = 1,
        int $limit = 6
    ): array {
        $qb = $this->createQueryBuilder('e')
            ->innerJoin('e.category', 'c')->addSelect('c');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('e.title LIKE :q OR e.description LIKE :q OR e.location LIKE :q')
                ->setParameter('q', '%' . trim($search) . '%');
        }

        if ($category !== null) {
            $qb->andWhere('e.category = :category')
                ->setParameter('category', $category);
        }

        if ($format === 'online') {
            $qb->andWhere('e.isOnline = true');
        } elseif ($format === 'onsite') {
            $qb->andWhere('e.isOnline = false');
        }

        if ($pricing === 'free') {
            $qb->andWhere('e.price = 0');
        } elseif ($pricing === 'paid') {
            $qb->andWhere('e.price > 0');
        }

        if ($availability === 'available') {
            $qb->andWhere('e.isAvailable = true AND e.startAt > :now')
                ->setParameter('now', new \DateTimeImmutable());
        } elseif ($availability === 'unavailable') {
            $qb->andWhere('e.isAvailable = false OR e.startAt <= :now')
                ->setParameter('now', new \DateTimeImmutable());
        }

        match ($sort) {
            'date_desc' => $qb->orderBy('e.startAt', 'DESC'),
            'price_asc' => $qb->orderBy('e.price', 'ASC'),
            'price_desc' => $qb->orderBy('e.price', 'DESC'),
            default => $qb->orderBy('e.startAt', 'ASC'),
        };

        $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb);
        $total = count($paginator);

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'pages' => max(1, (int) ceil($total / $limit)),
        ];
    }

    /**
     * @return list<Event>
     */
    public function findForAdmin(?string $search = null, ?Category $category = null, ?bool $isAvailable = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->innerJoin('e.category', 'c')->addSelect('c')
            ->orderBy('e.startAt', 'DESC');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('e.title LIKE :q OR e.location LIKE :q')
                ->setParameter('q', '%' . trim($search) . '%');
        }

        if ($category !== null) {
            $qb->andWhere('e.category = :category')
                ->setParameter('category', $category);
        }

        if ($isAvailable !== null) {
            $qb->andWhere('e.isAvailable = :avail')
                ->setParameter('avail', $isAvailable);
        }

        return $qb->getQuery()->getResult();
    }
}
