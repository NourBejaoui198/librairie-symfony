<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Service\StatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    public function index(StatsService $stats): Response
    {
        $statuts = $stats->commandesParStatut();
        $parStatut = array_combine($statuts['labels'], $statuts['values']);

        return $this->render('admin/dashboard/index.html.twig', [
            'caJour' => $stats->caJour(),
            'caMois' => $stats->caMois(),
            'caAnnee' => $stats->caAnnee(),
            'nbCommandes' => array_sum($statuts['values']),
            'enAttente' => $parStatut[Commande::STATUT_EN_ATTENTE] ?? 0,
            'caParMois' => $stats->caParMois(),
            'statuts' => $statuts,
            'topLivres' => $stats->topLivres(),
            'categories' => $stats->ventesParCategorie(),
            'clients' => $stats->nouveauxClientsParMois(),
            'stockFaible' => $stats->livresStockFaible(),
        ]);
    }
}