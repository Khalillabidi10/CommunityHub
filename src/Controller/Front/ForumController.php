<?php

namespace App\Controller\Front;

use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use App\Entity\User;
use App\Form\ForumPostType;
use App\Form\ForumTopicType;
use App\Repository\CategoryRepository;
use App\Repository\ForumTopicRepository;
use App\Security\Voter\ForumTopicVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/forum')]
class ForumController extends AbstractController
{
    #[Route('', name: 'app_forum_index', methods: ['GET'])]
    public function index(
        Request $request,
        ForumTopicRepository $topicRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $search = $request->query->get('q');
        $categoryId = $request->query->getInt('category');
        $status = $request->query->get('status');
        $page = max(1, $request->query->getInt('page', 1));

        $category = $categoryId > 0 ? $categoryRepository->find($categoryId) : null;
        $pagination = $topicRepository->findPaginated($search, $category, $status, $page, 10);

        return $this->render('front/forum/index.html.twig', [
            'topics' => $pagination['items'],
            'total' => $pagination['total'],
            'pages' => $pagination['pages'],
            'currentPage' => $page,
            'categories' => $categoryRepository->findAllOrdered(),
            'selectedCategory' => $category,
            'selectedStatus' => $status,
            'search' => $search,
        ]);
    }

    #[Route('/nouveau', name: 'app_forum_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $topic = new ForumTopic();
        $form = $this->createForm(ForumTopicType::class, $topic);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $topic->setAuthor($user);
            $baseSlug = strtolower($slugger->slug((string) $topic->getTitle())->toString());
            $topic->setSlug($baseSlug . '-' . bin2hex(random_bytes(3)));

            $em->persist($topic);
            $em->flush();

            $this->addFlash('success', 'Votre sujet a été publié sur le forum.');

            return $this->redirectToRoute('app_forum_show', ['slug' => $topic->getSlug()]);
        }

        return $this->render('front/forum/new.html.twig', [
            'topicForm' => $form,
        ]);
    }

    #[Route('/{slug}', name: 'app_forum_show', methods: ['GET', 'POST'])]
    public function show(
        string $slug,
        Request $request,
        ForumTopicRepository $topicRepository,
        EntityManagerInterface $em
    ): Response {
        $topic = $topicRepository->findOneBy(['slug' => $slug]);
        if (!$topic) {
            throw $this->createNotFoundException('Sujet introuvable.');
        }

        if ($request->isMethod('GET')) {
            $topic->incrementViewsCount();
            $em->flush();
        }

        $replyForm = null;
        if ($this->getUser() && $topic->getStatus() !== ForumTopic::STATUS_CLOSED) {
            $post = new ForumPost();
            $form = $this->createForm(ForumPostType::class, $post);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                /** @var User $user */
                $user = $this->getUser();
                $post->setTopic($topic);
                $post->setAuthor($user);
                $topic->setUpdatedAt(new \DateTimeImmutable());

                $em->persist($post);
                $em->flush();

                $this->addFlash('success', 'Votre réponse a été ajoutée.');

                return $this->redirectToRoute('app_forum_show', ['slug' => $topic->getSlug()]);
            }

            $replyForm = $form->createView();
        }

        return $this->render('front/forum/show.html.twig', [
            'topic' => $topic,
            'replyForm' => $replyForm,
        ]);
    }

    #[Route('/topic/{id}/resolve', name: 'app_forum_resolve', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function resolve(
        ForumTopic $topic,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted(ForumTopicVoter::MARK_RESOLVED, $topic);

        if (!$this->isCsrfTokenValid('resolve_topic_' . $topic->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $topic->setStatus(ForumTopic::STATUS_RESOLVED);
        $topic->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', 'Le sujet a été marqué comme résolu.');

        return $this->redirectToRoute('app_forum_show', ['slug' => $topic->getSlug()]);
    }

    #[Route('/post/{id}/solution', name: 'app_forum_mark_solution', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function markSolution(
        ForumPost $post,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $topic = $post->getTopic();
        if (!$topic) {
            throw $this->createNotFoundException();
        }

        $this->denyAccessUnlessGranted(ForumTopicVoter::MARK_RESOLVED, $topic);

        if (!$this->isCsrfTokenValid('solution_post_' . $post->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        foreach ($topic->getPosts() as $existingPost) {
            $existingPost->setIsSolution(false);
        }
        $post->setIsSolution(true);
        $topic->setStatus(ForumTopic::STATUS_RESOLVED);
        $em->flush();

        $this->addFlash('success', 'Réponse marquée comme solution.');

        return $this->redirectToRoute('app_forum_show', ['slug' => $topic->getSlug()]);
    }
}
