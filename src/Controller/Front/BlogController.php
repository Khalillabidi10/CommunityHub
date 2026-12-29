<?php

namespace App\Controller\Front;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/blog')]
class BlogController extends AbstractController
{
    #[Route('', name: 'app_blog_index', methods: ['GET'])]
    public function index(
        Request $request,
        ArticleRepository $articleRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $search = $request->query->get('q');
        $categoryId = $request->query->getInt('category');
        $page = max(1, $request->query->getInt('page', 1));

        $category = $categoryId > 0 ? $categoryRepository->find($categoryId) : null;
        $pagination = $articleRepository->findPaginatedPublished($search, $category, $page, 6);

        return $this->render('front/blog/index.html.twig', [
            'articles' => $pagination['items'],
            'total' => $pagination['total'],
            'pages' => $pagination['pages'],
            'currentPage' => $page,
            'categories' => $categoryRepository->findAllOrdered(),
            'selectedCategory' => $category,
            'search' => $search,
        ]);
    }

    #[Route('/{slug}', name: 'app_blog_show', methods: ['GET'])]
    public function show(string $slug, ArticleRepository $articleRepository, EntityManagerInterface $em): Response
    {
        $article = $articleRepository->findOneBy(['slug' => $slug, 'status' => Article::STATUS_PUBLISHED]);
        if (!$article) {
            throw $this->createNotFoundException('Article introuvable.');
        }

        $article->incrementViewsCount();
        $em->flush();

        return $this->render('front/blog/show.html.twig', [
            'article' => $article,
        ]);
    }
}
