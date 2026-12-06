<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use App\Security\Voter\CommandeVoter;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/account/commandes')]
final class CommandeClientController extends AbstractController
{
    #[Route('', name: 'client_commande_index', methods: ['GET'])]
    public function index(CommandeRepository $repo): Response
    {
        return $this->render('commande_client/index.html.twig', [
            'commandes' => $repo->findBy(['user' => $this->getUser()], ['dateCommande' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'client_commande_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('COMMANDE_VIEW', subject: 'commande')]
    public function show(Commande $commande): Response
    {
        return $this->render('commande_client/show.html.twig', ['commande' => $commande]);
    }

    #[Route('/{id}/cancel', name: 'client_commande_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('COMMANDE_VIEW', subject: 'commande')]
    public function cancel(Request $request, Commande $commande, OrderService $orders): Response
    {
        if (!$this->isCsrfTokenValid('cancel' . $commande->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if (!$this->isGranted(CommandeVoter::CANCEL, $commande)) {
            $this->addFlash('error', 'Cette commande ne peut plus être annulée.');
        } else {
            $orders->cancel($commande);
            $this->addFlash('success', 'Votre commande a été annulée.');
        }

        return $this->redirectToRoute('client_commande_show', ['id' => $commande->getId()]);
    }
}