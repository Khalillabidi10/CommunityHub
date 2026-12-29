<?php

namespace App\Controller\Admin;

use App\Entity\ForumPost;
use App\Entity\ForumTopic;
use App\Form\Admin\ForumTopicAdminType;
use App\Repository\CategoryRepository;
use App\Repository\ForumTopicRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/forum')]
#[IsGranted('ROLE_ADMIN')]
class AdminForumController extends AbstractController
{
    #[Route('', name: 'app_admin_forum_index', methods: ['GET'])]
    public function index(
        Request $request,
        ForumTopicRepository $topicRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $search = $request->query->get('q');
        $status = $request->query->get('status');
        $categoryId = $request->query->getInt('category');
        $category = $categoryId > 0 ? $categoryRepository->find($categoryId) : null;

        $pagination = $topicRepository->findPaginated($search, $category, $status, 1, 50);

        return $this->render('admin/forum/index.html.twig', [
            'topics' => $pagination['items'],
            'categories' => $categoryRepository->findAllOrdered(),
            'search' => $search,
            'status' => $status,
            'selectedCategory' => $category,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_admin_forum_edit', methods: ['GET', 'POST'])]
    public function edit(ForumTopic $topic, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ForumTopicAdminType::class, $topic);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $topic->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Sujet mis à jour.');

            return $this->redirectToRoute('app_admin_forum_index');
        }

        return $this->render('admin/forum/edit.html.twig', [
            'topic' => $topic,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_admin_forum_delete', methods: ['POST'])]
    public function delete(ForumTopic $topic, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_topic_' . $topic->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $em->remove($topic);
        $em->flush();
        $this->addFlash('success', 'Sujet et ses réponses supprimés.');

        return $this->redirectToRoute('app_admin_forum_index');
    }

    #[Route('/post/{id}/supprimer', name: 'app_admin_forum_post_delete', methods: ['POST'])]
    public function deletePost(ForumPost $post, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_post_' . $post->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $topicId = $post->getTopic()?->getId();
        $em->remove($post);
        $em->flush();
        $this->addFlash('success', 'Réponse supprimée.');

        return $this->redirectToRoute('app_admin_forum_edit', ['id' => $topicId]);
    }
}
