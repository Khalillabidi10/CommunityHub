<?php

namespace App\Repository;

use App\Entity\Article;
use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    /**
     * @return array{items: list<Article>, total: int, pages: int}
     */
    public function findPaginatedPublished(
        ?string $search = null,
        ?Category $category = null,
        int $page = 1,
        int $limit = 6
    ): array {
        $qb = $this->createQueryBuilder('a')
            ->innerJoin('a.category', 'c')->addSelect('c')
            ->innerJoin('a.author', 'u')->addSelect('u')
            ->where('a.status = :status')
            ->setParameter('status', Article::STATUS_PUBLISHED)
            ->orderBy('a.publishedAt', 'DESC');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('a.title LIKE :q OR a.summary LIKE :q OR a.content LIKE :q')
                ->setParameter('q', '%' . trim($search) . '%');
        }

        if ($category !== null) {
            $qb->andWhere('a.category = :category')
                ->setParameter('category', $category);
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

    /**
     * @return list<Article>
     */
    public function findForAdmin(?string $search = null, ?string $status = null, ?Category $category = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->innerJoin('a.category', 'c')->addSelect('c')
            ->innerJoin('a.author', 'u')->addSelect('u')
            ->orderBy('a.createdAt', 'DESC');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('a.title LIKE :q OR a.summary LIKE :q')
                ->setParameter('q', '%' . trim($search) . '%');
        }

        if ($status !== null && $status !== '') {
            $qb->andWhere('a.status = :status')
                ->setParameter('status', $status);
        }

        if ($category !== null) {
            $qb->andWhere('a.category = :category')
                ->setParameter('category', $category);
        }

        return $qb->getQuery()->getResult();
    }
}
