<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Form\LivreType;
use App\Repository\LivreRepository;
use App\Service\FileUploader;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/livre')]
final class LivreController extends AbstractController
{
    #[Route('/', name: 'app_livre_index', methods: ['GET'])]
    public function index(LivreRepository $livreRepository): Response
    {
        return $this->render('livre/index.html.twig', [
            'livres' => $livreRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_livre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $livre = new Livre();
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('couverture')->getData();
            if ($file) {
                $livre->setCouverture($uploader->upload($file));
            }

            $em->persist($livre);
            $em->flush();
            $this->addFlash('success', 'Livre ajouté.');

            return $this->redirectToRoute('app_livre_index');
        }

        return $this->render('livre/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'app_livre_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Livre $livre, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('couverture')->getData();
            if ($file) {
                $uploader->remove($livre->getCouverture()); // supprime l'ancienne image
                $livre->setCouverture($uploader->upload($file));
            }

            $em->flush();
            $this->addFlash('success', 'Livre modifié.');

            return $this->redirectToRoute('app_livre_index');
        }

        return $this->render('livre/edit.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_livre_delete', methods: ['POST'])]
    public function delete(Request $request, Livre $livre, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        if ($this->isCsrfTokenValid('delete' . $livre->getId(), $request->getPayload()->getString('_token'))) {
            $couverture = $livre->getCouverture();

            try {
                $em->remove($livre);
                $em->flush();
                $uploader->remove($couverture);
                $this->addFlash('success', 'Livre supprimé.');
            } catch (ForeignKeyConstraintViolationException) {
                // le livre figure déjà dans des commandes : on garde l'historique
                $this->addFlash('error', 'Impossible : ce livre figure dans des commandes. Mettez son stock à 0 à la place.');
            }
        }

        return $this->redirectToRoute('app_livre_index');
    }
}