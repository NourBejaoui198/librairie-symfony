<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cart')]
final class CartController extends AbstractController
{
    #[Route('', name: 'cart_index', methods: ['GET'])]
    public function index(CartService $cart): Response
    {
        $items = $cart->getItems();

        return $this->render('cart/index.html.twig', [
            'items' => $items,
            'total' => $cart->getTotal($items),
        ]);
    }

    #[Route('/add/{id}', name: 'cart_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function add(Request $request, Livre $livre, CartService $cart): Response
    {
        $this->checkToken($request);

        $quantite = max(1, $request->getPayload()->getInt('quantite', 1));

        if ($cart->add($livre, $quantite)) {
            $this->addFlash('success', 'Livre ajouté au panier.');
        } elseif ($livre->getStock() === 0) {
            $this->addFlash('error', 'Ce livre est en rupture de stock.');
        } else {
            $this->addFlash('error', 'Stock limité : quantité maximale atteinte (' . $livre->getStock() . ').');
        }

        return $this->redirectToRoute('cart_index');
    }

    #[Route('/update/{id}', name: 'cart_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function update(Request $request, Livre $livre, CartService $cart): Response
    {
        $this->checkToken($request);

        $quantite = $request->getPayload()->getInt('quantite');

        if ($cart->setQuantity($livre, $quantite)) {
            $this->addFlash('success', 'Panier mis à jour.');
        } else {
            $this->addFlash('error', 'Quantité limitée au stock disponible (' . $livre->getStock() . ').');
        }

        return $this->redirectToRoute('cart_index');
    }

    #[Route('/remove/{id}', name: 'cart_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(Request $request, Livre $livre, CartService $cart): Response
    {
        $this->checkToken($request);

        $cart->remove($livre->getId());
        $this->addFlash('success', 'Livre retiré du panier.');

        return $this->redirectToRoute('cart_index');
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('cart', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}