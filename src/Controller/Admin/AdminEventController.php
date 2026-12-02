<?php

namespace App\Controller\Admin;

use App\Entity\Event;
use App\Form\Admin\EventType;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Service\FileUploaderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/ateliers')]
#[IsGranted('ROLE_ADMIN')]
class AdminEventController extends AbstractController
{
    #[Route('', name: 'app_admin_event_index', methods: ['GET'])]
    public function index(
        Request $request,
        EventRepository $eventRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $search = $request->query->get('q');
        $categoryId = $request->query->getInt('category');
        $availParam = $request->query->get('available');

        $category = $categoryId > 0 ? $categoryRepository->find($categoryId) : null;
        $isAvailable = match ($availParam) {
            '1' => true,
            '0' => false,
            default => null,
        };

        return $this->render('admin/event/index.html.twig', [
            'events' => $eventRepository->findForAdmin($search, $category, $isAvailable),
            'categories' => $categoryRepository->findAllOrdered(),
            'search' => $search,
            'selectedCategory' => $category,
            'available' => $availParam,
        ]);
    }

    #[Route('/ajouter', name: 'app_admin_event_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        FileUploaderService $uploader
    ): Response {
        $event = new Event();
        $form = $this->createForm(EventType::class, $event, ['has_image' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $event->setSlug(strtolower($slugger->slug((string) $event->getTitle())->toString()) . '-' . bin2hex(random_bytes(2)));

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile !== null) {
                $event->setImage($uploader->upload($imageFile, 'events'));
            }

            $em->persist($event);
            $em->flush();
            $this->addFlash('success', 'Atelier créé avec succès.');

            return $this->redirectToRoute('app_admin_event_index');
        }

        return $this->render('admin/event/form.html.twig', [
            'form' => $form,
            'event' => $event,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_admin_event_edit', methods: ['GET', 'POST'])]
    public function edit(
        Event $event,
        Request $request,
        EntityManagerInterface $em,
        FileUploaderService $uploader
    ): Response {
        $hasImage = $event->getImage() !== null;
        $form = $this->createForm(EventType::class, $event, ['has_image' => $hasImage]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($hasImage && $form->get('removeImage')->getData()) {
                $uploader->remove($event->getImage(), 'events');
                $event->setImage(null);
            }

            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile !== null) {
                $uploader->remove($event->getImage(), 'events');
                $event->setImage($uploader->upload($imageFile, 'events'));
            }

            $em->flush();
            $this->addFlash('success', 'Atelier mis à jour.');

            return $this->redirectToRoute('app_admin_event_index');
        }

        return $this->render('admin/event/form.html.twig', [
            'form' => $form,
            'event' => $event,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_admin_event_delete', methods: ['POST'])]
    public function delete(
        Event $event,
        Request $request,
        EntityManagerInterface $em,
        FileUploaderService $uploader
    ): Response {
        if (!$this->isCsrfTokenValid('delete_event_' . $event->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($event->getReservations()->count() > 0) {
            $this->addFlash('error', 'Impossible de supprimer cet atelier car il possède des réservations. Marquez-le comme indisponible à la place.');

            return $this->redirectToRoute('app_admin_event_index');
        }

        $uploader->remove($event->getImage(), 'events');
        $em->remove($event);
        $em->flush();
        $this->addFlash('success', 'Atelier supprimé.');

        return $this->redirectToRoute('app_admin_event_index');
    }
}
