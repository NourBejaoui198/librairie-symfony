<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\User;
use App\Form\CheckoutType;
use App\Service\CartService;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/checkout')]
final class CheckoutController extends AbstractController
{
    #[Route('', name: 'checkout', methods: ['GET', 'POST'])]
    public function index(Request $request, CartService $cart, OrderService $orders): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $items = $cart->getItems();
        if (!$items) {
            $this->addFlash('error', 'Votre panier est vide.');

            return $this->redirectToRoute('cart_index');
        }

        $form = $this->createForm(CheckoutType::class, [
            'pays' => 'Tunisie',
            'telephone' => $user->getTelephone(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $commande = $orders->placeOrder($user, $form->getData());
            } catch (\DomainException $e) {
                $this->addFlash('error', $e->getMessage());

                return $this->redirectToRoute('cart_index');
            }

            return $this->redirectToRoute('checkout_confirmation', ['id' => $commande->getId()]);
        }

        return $this->render('checkout/index.html.twig', [
            'form' => $form,
            'items' => $items,
            'total' => $cart->getTotal($items),
        ]);
    }

    #[Route('/confirmation/{id}', name: 'checkout_confirmation', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('COMMANDE_VIEW', subject: 'commande')]
    public function confirmation(Commande $commande): Response
    {
        return $this->render('checkout/confirmation.html.twig', ['commande' => $commande]);
    }
}