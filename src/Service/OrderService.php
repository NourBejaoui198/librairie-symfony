<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Livre;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private EntityManagerInterface $em,
        private CartService $cart,
    ) {
    }

    /**
     * Transforme le panier en commande.
     * Tout est enregistré dans une seule transaction : en cas d'erreur, rien n'est créé.
     *
     * @param array{adresseLivraison: string, ville: string, codePostal: string, pays: string, telephone: string, modePaiement: string} $data
     *
     * @throws \DomainException
     */
    public function placeOrder(User $user, array $data): Commande
    {
        $items = $this->cart->getItems();

        if (!$items) {
            throw new \DomainException('Votre panier est vide.');
        }

        // RG2 : premier contrôle du stock, avant d'ouvrir la transaction
        foreach ($items as $item) {
            if ($item['depasse']) {
                throw new \DomainException(sprintf(
                    'Stock insuffisant pour « %s » (disponible : %d).',
                    $item['livre']->getTitre(),
                    $item['livre']->getStock()
                ));
            }
        }

        $commande = $this->em->wrapInTransaction(function () use ($user, $data, $items) {
            $commande = new Commande();
            $commande->setReference(sprintf('CMD-%s-%s', date('Y'), strtoupper(bin2hex(random_bytes(4)))));
            $commande->setUser($user);
            $commande->setModePaiement($data['modePaiement']);
            $commande->setAdresseLivraison($data['adresseLivraison']);
            $commande->setVille($data['ville']);
            $commande->setCodePostal($data['codePostal']);
            $commande->setPays($data['pays']);
            $commande->setTelephone($data['telephone']);

            $total = 0.0;

            foreach ($items as $item) {
                // Verrou : deux clients ne peuvent pas acheter le dernier exemplaire en même temps
                $livre = $this->em->find(Livre::class, $item['livre']->getId(), LockMode::PESSIMISTIC_WRITE);

                if (!$livre || $livre->getStock() < $item['quantite']) {
                    throw new \DomainException('Un livre de votre panier n\'est plus disponible en quantité suffisante.');
                }

                // Le stock diminue
                $livre->setStock($livre->getStock() - $item['quantite']);

                // RG3 : le prix est figé dans la ligne
                $ligne = new LigneCommande();
                $ligne->setLivre($livre);
                $ligne->setQuantite($item['quantite']);
                $ligne->setPrixUnitaire($livre->getPrix());
                $commande->addLigneCommande($ligne);
                $this->em->persist($ligne);

                $total += $livre->getPrix() * $item['quantite'];
            }

            // RG4 : total = somme des (prix × quantité)
            $commande->setTotal(round($total, 2));
            $this->em->persist($commande);

            return $commande;
        });

        // RG5 : le panier est vidé dès que la commande est validée
        $this->cart->clear();

        return $commande;
    }

    /** Annule une commande et remet les livres en stock. */
    public function cancel(Commande $commande): void
    {
        $this->em->wrapInTransaction(function () use ($commande) {
            foreach ($commande->getLigneCommandes() as $ligne) {
                $livre = $ligne->getLivre();
                $livre->setStock($livre->getStock() + $ligne->getQuantite());
            }

            $commande->setStatut(Commande::STATUT_ANNULEE);
        });
    }
}