<?php

namespace App\Controller\Admin;

use App\Entity\Article;
use App\Entity\User;
use App\Form\Admin\ArticleType;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Service\FileUploaderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/articles')]
#[IsGranted('ROLE_ADMIN')]
class AdminArticleController extends AbstractController
{
    #[Route('', name: 'app_admin_article_index', methods: ['GET'])]
    public function index(
        Request $request,
        ArticleRepository $articleRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $search = $request->query->get('q');
        $status = $request->query->get('status');
        $categoryId = $request->query->getInt('category');
        $category = $categoryId > 0 ? $categoryRepository->find($categoryId) : null;

        return $this->render('admin/article/index.html.twig', [
            'articles' => $articleRepository->findForAdmin($search, $status, $category),
            'categories' => $categoryRepository->findAllOrdered(),
            'search' => $search,
            'status' => $status,
            'selectedCategory' => $category,
        ]);
    }

    #[Route('/ajouter', name: 'app_admin_article_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        FileUploaderService $uploader
    ): Response {
        $article = new Article();
        $form = $this->createForm(ArticleType::class, $article, ['has_image' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $article->setAuthor($user);
            $article->setSlug(strtolower($slugger->slug((string) $article->getTitle())->toString()) . '-' . bin2hex(random_bytes(2)));

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('coverImageFile')->getData();
            if ($imageFile !== null) {
                $article->setCoverImage($uploader->upload($imageFile, 'articles'));
            }

            $em->persist($article);
            $em->flush();
            $this->addFlash('success', 'Article créé avec succès.');

            return $this->redirectToRoute('app_admin_article_index');
        }

        return $this->render('admin/article/form.html.twig', [
            'form' => $form,
            'article' => $article,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_admin_article_edit', methods: ['GET', 'POST'])]
    public function edit(
        Article $article,
        Request $request,
        EntityManagerInterface $em,
        FileUploaderService $uploader
    ): Response {
        $hasImage = $article->getCoverImage() !== null;
        $form = $this->createForm(ArticleType::class, $article, ['has_image' => $hasImage]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($hasImage && $form->get('removeImage')->getData()) {
                $uploader->remove($article->getCoverImage(), 'articles');
                $article->setCoverImage(null);
            }

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('coverImageFile')->getData();
            if ($imageFile !== null) {
                $uploader->remove($article->getCoverImage(), 'articles');
                $article->setCoverImage($uploader->upload($imageFile, 'articles'));
            }

            $article->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();
            $this->addFlash('success', 'Article mis à jour.');

            return $this->redirectToRoute('app_admin_article_index');
        }

        return $this->render('admin/article/form.html.twig', [
            'form' => $form,
            'article' => $article,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_admin_article_delete', methods: ['POST'])]
    public function delete(
        Article $article,
        Request $request,
        EntityManagerInterface $em,
        FileUploaderService $uploader
    ): Response {
        if (!$this->isCsrfTokenValid('delete_article_' . $article->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $uploader->remove($article->getCoverImage(), 'articles');
        $em->remove($article);
        $em->flush();
        $this->addFlash('success', 'Article supprimé.');

        return $this->redirectToRoute('app_admin_article_index');
    }
}
