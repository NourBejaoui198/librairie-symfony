<?php

namespace App\Service;

use App\Entity\Livre;
use App\Repository\LivreRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private LivreRepository $livreRepository,
    ) {
    }

    /** @return array<int, int> id du livre => quantité */
    public function getRaw(): array
    {
        return $this->requestStack->getSession()->get(self::SESSION_KEY, []);
    }

    private function save(array $cart): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    /** Ajoute un livre. Retourne false si le stock a limité la quantité (RG2). */
    public function add(Livre $livre, int $quantite = 1): bool
    {
        $cart = $this->getRaw();
        $id = $livre->getId();
        $souhaitee = ($cart[$id] ?? 0) + max(1, $quantite);
        $finale = min($souhaitee, $livre->getStock());

        if ($finale > 0) {
            $cart[$id] = $finale;
            $this->save($cart);
        }

        return $souhaitee <= $livre->getStock();
    }

    /** Change la quantité. Retourne false si le stock a limité la quantité (RG2). */
    public function setQuantity(Livre $livre, int $quantite): bool
    {
        if ($quantite <= 0) {
            $this->remove($livre->getId());

            return true;
        }

        $finale = min($quantite, $livre->getStock());
        if ($finale <= 0) {
            $this->remove($livre->getId());

            return false;
        }

        $cart = $this->getRaw();
        $cart[$livre->getId()] = $finale;
        $this->save($cart);

        return $quantite <= $livre->getStock();
    }

    public function remove(int $id): void
    {
        $cart = $this->getRaw();
        unset($cart[$id]);
        $this->save($cart);
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    /** Nombre total d'articles (pour le menu). */
    public function getCount(): int
    {
        return array_sum($this->getRaw());
    }

    /** @return array<int, array{livre: Livre, quantite: int, sousTotal: float, depasse: bool}> */
    public function getItems(): array
    {
        $cart = $this->getRaw();
        if (!$cart) {
            return [];
        }

        $livres = $this->livreRepository->findBy(['id' => array_keys($cart)]);

        // Nettoie les livres supprimés entre-temps
        $trouves = array_map(fn (Livre $l) => $l->getId(), $livres);
        $propre = array_intersect_key($cart, array_flip($trouves));
        if (count($propre) !== count($cart)) {
            $this->save($propre);
        }

        $items = [];
        foreach ($livres as $livre) {
            $quantite = $cart[$livre->getId()];
            $items[] = [
                'livre' => $livre,
                'quantite' => $quantite,
                'sousTotal' => $livre->getPrix() * $quantite,
                'depasse' => $quantite > $livre->getStock(),
            ];
        }

        return $items;
    }

    public function getTotal(?array $items = null): float
    {
        $items ??= $this->getItems();

        return array_sum(array_column($items, 'sousTotal'));
    }
}