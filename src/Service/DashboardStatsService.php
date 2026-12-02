<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Repository\ArticleRepository;
use App\Repository\EventRepository;
use App\Repository\ForumTopicRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;

/**
 * Agrège les statistiques réelles de la base de données pour le Dashboard administrateur.
 */
class DashboardStatsService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EventRepository $eventRepository,
        private readonly ArticleRepository $articleRepository,
        private readonly ForumTopicRepository $topicRepository,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $pending = $this->reservationRepository->countByStatus(Reservation::STATUS_PENDING);
        $confirmed = $this->reservationRepository->countByStatus(Reservation::STATUS_CONFIRMED);
        $cancelled = $this->reservationRepository->countByStatus(Reservation::STATUS_CANCELLED);
        $rejected = $this->reservationRepository->countByStatus(Reservation::STATUS_REJECTED);

        return [
            'totalClients' => $this->userRepository->countClients(),
            'totalEvents' => $this->eventRepository->count([]),
            'totalArticles' => $this->articleRepository->count([]),
            'totalTopics' => $this->topicRepository->count([]),
            'totalReservations' => $pending + $confirmed + $cancelled + $rejected,
            'pendingReservations' => $pending,
            'confirmedReservations' => $confirmed,
            'cancelledReservations' => $cancelled + $rejected,
            'rejectedReservations' => $rejected,
            'confirmedRevenue' => $this->reservationRepository->getConfirmedRevenue(),
            'recentReservations' => $this->reservationRepository->findBy([], ['createdAt' => 'DESC'], 5),
        ];
    }
}
