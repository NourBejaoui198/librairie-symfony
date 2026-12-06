<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Livre;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // Admin
        $admin = new User();
        $admin->setEmail('admin@librairie.tn');
        $admin->setNom('Admin');
        $admin->setPrenom('Site');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'Admin#2026'));
        $manager->persist($admin);

        // Client
        $client = new User();
        $client->setEmail('client@librairie.tn');
        $client->setNom('Ben Ali');
        $client->setPrenom('Sami');
        $client->setPassword($this->hasher->hashPassword($client, 'Client#2026'));
        $manager->persist($client);

        // Catégories
        $categories = [];
        foreach (['Roman', 'Science', 'Histoire', 'Jeunesse', 'Informatique'] as $nom) {
            $c = new Categorie();
            $c->setNom($nom);
            $c->setDescription("Livres de la catégorie $nom");
            $manager->persist($c);
            $categories[] = $c;
        }

        // 30 livres
        $livres = [];
        for ($i = 1; $i <= 30; $i++) {
            $l = new Livre();
            $l->setTitre("Livre numéro $i");
            $l->setAuteur('Auteur ' . (($i % 6) + 1));
            $l->setDescription("Description du livre $i.");
            $l->setPrix(rand(10, 80) + 0.5);
            $l->setStock(rand(0, 25));
            $l->setLangue($i % 3 === 0 ? 'Anglais' : 'Français');
            $l->setNbPages(rand(120, 600));
            $l->setDatePublication(new \DateTimeImmutable('-' . rand(1, 2000) . ' days'));
            $l->setCategorie($categories[$i % 5]);
            $manager->persist($l);
            $livres[] = $l;
        }

        // 8 commandes de test pour le client
        for ($i = 1; $i <= 8; $i++) {
            $commande = new Commande();
            $commande->setReference(sprintf('CMD-2026-%04d', $i));
            $commande->setDateCommande(new \DateTimeImmutable('-' . ($i * 3) . ' days'));
            $commande->setStatut(Commande::STATUTS[$i % 5]);
            $commande->setModePaiement('Paiement à la livraison');
            $commande->setAdresseLivraison('12 rue de la Liberté');
            $commande->setVille('Tunis');
            $commande->setCodePostal('1000');
            $commande->setPays('Tunisie');
            $commande->setTelephone('20123456');
            $commande->setUser($client);

            $total = 0;
            foreach ([$livres[$i], $livres[$i + 10]] as $livre) {
                $ligne = new LigneCommande();
                $ligne->setLivre($livre);
                $ligne->setQuantite(rand(1, 3));
                $ligne->setPrixUnitaire($livre->getPrix());
                $commande->addLigneCommande($ligne);
                $manager->persist($ligne);

                $total += $ligne->getPrixUnitaire() * $ligne->getQuantite();
            }

            $commande->setTotal($total);
            $manager->persist($commande);
        }

        $manager->flush();
    }
}