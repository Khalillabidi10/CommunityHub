<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
class AdminReservationController extends AbstractController
{
    #[Route('', name: 'app_admin_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $reservationRepository): Response
    {
        $search = $request->query->get('q');
        $status = $request->query->get('status');

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $reservationRepository->findForAdmin($search, $status),
            'search' => $search,
            'status' => $status,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_reservation_show', methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('admin/reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/statut/{newStatus}', name: 'app_admin_reservation_status', methods: ['POST'])]
    public function updateStatus(
        Reservation $reservation,
        string $newStatus,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('admin_res_status_' . $reservation->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $allowed = [
            Reservation::STATUS_CONFIRMED,
            Reservation::STATUS_REJECTED,
            Reservation::STATUS_CANCELLED,
            Reservation::STATUS_PENDING,
        ];

        if (!in_array($newStatus, $allowed, true)) {
            $this->addFlash('error', 'Statut invalide.');

            return $this->redirectToRoute('app_admin_reservation_index');
        }

        $reservation->setStatus($newStatus);
        $em->flush();

        $this->addFlash('success', sprintf('Statut de la réservation %s mis à jour : %s.', $reservation->getReference(), $reservation->getStatusLabel()));

        return $this->redirectToRoute('app_admin_reservation_show', ['id' => $reservation->getId()]);
    }
}
