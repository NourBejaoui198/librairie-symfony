<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/client')]
final class ClientAdminController extends AbstractController
{
    #[Route('/', name: 'admin_client_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $repo): Response
    {
        $q = trim($request->query->getString('q'));

        return $this->render('client_admin/index.html.twig', [
            'clients' => $repo->findClients($q ?: null),
            'q' => $q,
        ]);
    }

    #[Route('/{id}', name: 'admin_client_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $client): Response
    {
        if (in_array('ROLE_ADMIN', $client->getRoles(), true)) {
            throw $this->createNotFoundException();
        }

        return $this->render('client_admin/show.html.twig', [
            'client' => $client,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_client_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, User $client, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $client->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // Jamais d'administrateur, jamais soi-même
        if (in_array('ROLE_ADMIN', $client->getRoles(), true) || $client === $this->getUser()) {
            $this->addFlash('error', 'Ce compte ne peut pas être supprimé.');

            return $this->redirectToRoute('admin_client_index');
        }

        // On garde l'historique des ventes (statistiques)
        if (count($client->getCommandes()) > 0) {
            $this->addFlash('error', 'Impossible : ce client a des commandes. Supprimez ou conservez-les d\'abord.');

            return $this->redirectToRoute('admin_client_show', ['id' => $client->getId()]);
        }

        try {
            // Demandes de réinitialisation de mot de passe liées à ce compte
            $em->createQuery('DELETE FROM App\Entity\ResetPasswordRequest r WHERE r.user = :u')
               ->setParameter('u', $client)
               ->execute();

            $em->remove($client);
            $em->flush();
            $this->addFlash('success', 'Client supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', 'Suppression impossible : des données sont encore liées à ce client.');
        }

        return $this->redirectToRoute('admin_client_index');
    }
}