<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/commande')]
final class CommandeAdminController extends AbstractController
{
    #[Route('/', name: 'admin_commande_index', methods: ['GET'])]
    public function index(Request $request, CommandeRepository $repo): Response
    {
        $statut = $request->query->getString('statut');
        $du = $request->query->getString('du');
        $au = $request->query->getString('au');
        $client = trim($request->query->getString('client'));

        return $this->render('commande_admin/index.html.twig', [
            'commandes' => $repo->findByFilters($statut ?: null, $du ?: null, $au ?: null, $client ?: null),
            'statuts' => Commande::STATUTS,
            'filtres' => compact('statut', 'du', 'au', 'client'),
        ]);
    }

    #[Route('/{id}', name: 'admin_commande_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        return $this->render('commande_admin/show.html.twig', [
            'commande' => $commande,
            'statuts' => Commande::STATUTS,
        ]);
    }

    #[Route('/{id}/statut', name: 'admin_commande_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function statut(Request $request, Commande $commande, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('statut' . $commande->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $nouveau = $request->getPayload()->getString('statut');

        if (!in_array($nouveau, Commande::STATUTS, true)) {
            $this->addFlash('error', 'Statut invalide.');

            return $this->redirectToRoute('admin_commande_show', ['id' => $commande->getId()]);
        }

        if ($commande->getStatut() === Commande::STATUT_ANNULEE) {
            $this->addFlash('error', 'Une commande annulée ne peut plus changer de statut.');

            return $this->redirectToRoute('admin_commande_show', ['id' => $commande->getId()]);
        }

        // Annulation : on remet les livres en stock
        if ($nouveau === Commande::STATUT_ANNULEE) {
            foreach ($commande->getLigneCommandes() as $ligne) {
                $livre = $ligne->getLivre();
                $livre->setStock($livre->getStock() + $ligne->getQuantite());
            }
        }

        $commande->setStatut($nouveau);
        $em->flush();
        $this->addFlash('success', 'Statut mis à jour : ' . $nouveau . '.');

        return $this->redirectToRoute('admin_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/delete', name: 'admin_commande_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Commande $commande, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $commande->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // On ne supprime que les commandes annulées (stock déjà remis, historique préservé)
        if ($commande->getStatut() !== Commande::STATUT_ANNULEE) {
            $this->addFlash('error', 'Annulez d\'abord la commande avant de la supprimer.');

            return $this->redirectToRoute('admin_commande_show', ['id' => $commande->getId()]);
        }

        $em->remove($commande);
        $em->flush();
        $this->addFlash('success', 'Commande supprimée.');

        return $this->redirectToRoute('admin_commande_index');
    }
}