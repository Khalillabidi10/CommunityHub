<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\ForumTopic;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ForumTopic>
 */
class ForumTopicRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ForumTopic::class);
    }

    /**
     * @return array{items: list<ForumTopic>, total: int, pages: int}
     */
    public function findPaginated(
        ?string $search = null,
        ?Category $category = null,
        ?string $status = null,
        int $page = 1,
        int $limit = 10
    ): array {
        $qb = $this->createQueryBuilder('t')
            ->innerJoin('t.category', 'c')->addSelect('c')
            ->innerJoin('t.author', 'u')->addSelect('u')
            ->orderBy('t.isPinned', 'DESC')
            ->addOrderBy('t.updatedAt', 'DESC');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('t.title LIKE :q OR t.content LIKE :q')
                ->setParameter('q', '%' . trim($search) . '%');
        }

        if ($category !== null) {
            $qb->andWhere('t.category = :category')
                ->setParameter('category', $category);
        }

        if ($status !== null && $status !== '') {
            $qb->andWhere('t.status = :status')
                ->setParameter('status', $status);
        }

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
}
