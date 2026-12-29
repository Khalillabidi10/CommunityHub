<?php

namespace App\Controller\Front;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use App\Repository\EventRepository;
use App\Repository\ForumTopicRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        ArticleRepository $articleRepository,
        EventRepository $eventRepository,
        ForumTopicRepository $forumTopicRepository
    ): Response {
        $articles = $articleRepository->findPaginatedPublished(null, null, 1, 3)['items'];
        $events = $eventRepository->findCatalog(null, null, null, null, 'available', 'date_asc', 1, 3)['items'];
        $topics = $forumTopicRepository->findPaginated(null, null, null, 1, 4)['items'];

        return $this->render('front/home.html.twig', [
            'articles' => $articles,
            'events' => $events,
            'topics' => $topics,
        ]);
    }
}
