<?php

namespace App\Controller;

use App\Repository\EvenementRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class StatsController extends AbstractController
{
    #[Route('/stat', name: 'app_stat_index')]
    public function index(
        EvenementRepository $evenementRepository,
        UserRepository $userRepository,
        EntityManagerInterface $em
    ): Response {
        $totalEvents = $evenementRepository->count([]);
        $totalUsers = $userRepository->count([]);

        // Utiliser executeQuery + fetchAllAssociative pour Doctrine DBAL 3+
        $sqlYear = "SELECT YEAR(event_date) AS year, COUNT(id) AS count
                    FROM evenement
                    WHERE event_date IS NOT NULL
                    GROUP BY year
                    ORDER BY year ASC";
        $stmtYear = $em->getConnection()->executeQuery($sqlYear);
        $eventsByYear = $stmtYear->fetchAllAssociative();

        $sqlMonthYear = "SELECT YEAR(event_date) AS year, MONTH(event_date) AS month, COUNT(id) AS count
                         FROM evenement
                         WHERE event_date IS NOT NULL
                         GROUP BY year, month
                         ORDER BY year ASC, month ASC";
        $stmtMonthYear = $em->getConnection()->executeQuery($sqlMonthYear);
        $eventsByMonthYear = $stmtMonthYear->fetchAllAssociative();

    $sqlType = "SELECT type_evenement AS type, COUNT(id) AS count
                FROM evenement
                WHERE type_evenement IS NOT NULL
                GROUP BY type_evenement
                ORDER BY count DESC";
    $stmtType = $em->getConnection()->executeQuery($sqlType);
    $eventsByType = $stmtType->fetchAllAssociative();

        return $this->render('stat/index.html.twig', [
            'totalEvents' => $totalEvents,
            'totalUsers' => $totalUsers,
            'eventsByYear' => $eventsByYear,
            'eventsByMonthYear' => $eventsByMonthYear,
            'eventsByType' => $eventsByType,

        ]);
    }
}
