<?php

namespace App\Controller\Front;

use App\Entity\Reservation;
use App\Entity\User;
use App\Form\ReservationType;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Service\ReservationManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/ateliers')]
class EventController extends AbstractController
{
    #[Route('', name: 'app_event_index', methods: ['GET'])]
    public function index(
        Request $request,
        EventRepository $eventRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $search = $request->query->get('q');
        $categoryId = $request->query->getInt('category');
        $format = $request->query->get('format');
        $pricing = $request->query->get('pricing');
        $availability = $request->query->get('availability');
        $sort = $request->query->get('sort', 'date_asc');
        $page = max(1, $request->query->getInt('page', 1));

        $category = $categoryId > 0 ? $categoryRepository->find($categoryId) : null;
        $pagination = $eventRepository->findCatalog($search, $category, $format, $pricing, $availability, $sort, $page, 6);

        return $this->render('front/event/index.html.twig', [
            'events' => $pagination['items'],
            'total' => $pagination['total'],
            'pages' => $pagination['pages'],
            'currentPage' => $page,
            'categories' => $categoryRepository->findAllOrdered(),
            'selectedCategory' => $category,
            'search' => $search,
            'format' => $format,
            'pricing' => $pricing,
            'availability' => $availability,
            'sort' => $sort,
        ]);
    }

    #[Route('/{slug}', name: 'app_event_show', methods: ['GET', 'POST'])]
    public function show(
        string $slug,
        Request $request,
        EventRepository $eventRepository,
        ReservationManager $reservationManager
    ): Response {
        $event = $eventRepository->findOneBy(['slug' => $slug]);
        if (!$event) {
            throw $this->createNotFoundException('Atelier introuvable.');
        }

        $reservationForm = null;
        if ($this->getUser() && $event->isBookable()) {
            $reservation = new Reservation();
            $form = $this->createForm(ReservationType::class, $reservation, [
                'max_seats' => $event->getRemainingSeats(),
            ]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    /** @var User $user */
                    $user = $this->getUser();
                    $created = $reservationManager->createReservation(
                        $user,
                        $event,
                        $reservation->getSeats(),
                        $reservation->getNotes()
                    );
                    $this->addFlash('success', sprintf('Réservation %s enregistrée !', $created->getReference()));

                    return $this->redirectToRoute('app_reservation_show', ['id' => $created->getId()]);
                } catch (\DomainException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }

            $reservationForm = $form->createView();
        }

        return $this->render('front/event/show.html.twig', [
            'event' => $event,
            'reservationForm' => $reservationForm,
        ]);
    }
}
