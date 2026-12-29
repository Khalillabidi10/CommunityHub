<?php

namespace App\Service;

use App\Entity\Event;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Gère la logique métier des réservations (capacité, calcul du montant, annulation).
 */
class ReservationManager
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function createReservation(User $user, Event $event, int $seats, ?string $notes = null): Reservation
    {
        if (!$event->isAvailable()) {
            throw new \DomainException('Cet atelier n\'est actuellement pas disponible à la réservation.');
        }

        if ($event->getStartAt() <= new \DateTimeImmutable()) {
            throw new \DomainException('Cet atelier a déjà commencé ou est terminé.');
        }

        $remaining = $event->getRemainingSeats();
        if ($seats < 1 || $seats > $remaining) {
            throw new \DomainException(sprintf('Nombre de places invalide. Places restantes : %d.', $remaining));
        }

        $total = number_format((float) $event->getPrice() * $seats, 2, '.', '');

        $reservation = (new Reservation())
            ->setUser($user)
            ->setEvent($event)
            ->setSeats($seats)
            ->setTotalAmount($total)
            ->setNotes($notes)
            ->setStatus(Reservation::STATUS_PENDING);

        $this->em->persist($reservation);
        $this->em->flush();

        return $reservation;
    }

    public function cancelByUser(Reservation $reservation): void
    {
        if (!$reservation->canBeCancelledByUser()) {
            throw new \DomainException('Cette réservation ne peut plus être annulée.');
        }

        $reservation->setStatus(Reservation::STATUS_CANCELLED);
        $this->em->flush();
    }
}
