<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(LivreRepository $livres, CategorieRepository $categories): Response
    {
        return $this->render('home/index.html.twig', [
            'recents' => $livres->findRecents(8),
            'meilleures' => $livres->findMeilleuresVentes(4),
            'categories' => $categories->findAll(),
        ]);
    }
}