<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Repository\CategorieRepository;
use App\Repository\LivreRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogueController extends AbstractController
{
    #[Route('/catalogue', name: 'catalogue_index', methods: ['GET'])]
    public function index(
        Request $request,
        LivreRepository $repo,
        CategorieRepository $categories,
        PaginatorInterface $paginator
    ): Response {
        $filtres = [
            'q' => trim($request->query->getString('q')),
            'categorie' => $request->query->getString('categorie'),
            'auteur' => $request->query->getString('auteur'),
            'langue' => $request->query->getString('langue'),
            'prixMin' => $request->query->getString('prixMin'),
            'prixMax' => $request->query->getString('prixMax'),
            'disponible' => $request->query->getString('disponible'),
            'tri' => $request->query->getString('tri'),
        ];

        $pagination = $paginator->paginate(
            $repo->queryCatalogue($filtres),
            $request->query->getInt('page', 1),
            9
        );

        return $this->render('catalogue/index.html.twig', [
            'pagination' => $pagination,
            'filtres' => $filtres,
            'categories' => $categories->findAll(),
            'auteurs' => $repo->findAuteurs(),
            'langues' => ['Français', 'Anglais', 'Arabe'],
        ]);
    }

    #[Route('/livre/{id}', name: 'catalogue_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Livre $livre): Response
    {
        return $this->render('catalogue/show.html.twig', ['livre' => $livre]);
    }
}