<?php
namespace App\DataFixtures;

use App\Entity\{Categorie, Livre, User};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        // Admin
        $admin = (new User())->setEmail('admin@librairie.tn')->setNom('Admin')
            ->setPrenom('Site')->setRoles(['ROLE_ADMIN'])->setCreatedAt(new \DateTimeImmutable());
        $admin->setPassword($this->hasher->hashPassword($admin, 'Admin#2026'));
        $manager->persist($admin);

        // Client
        $client = (new User())->setEmail('client@librairie.tn')->setNom('Ben Ali')
            ->setPrenom('Sami')->setCreatedAt(new \DateTimeImmutable());
        $client->setPassword($this->hasher->hashPassword($client, 'Client#2026'));
        $manager->persist($client);

        // Catégories
        $cats = [];
        foreach (['Roman', 'Science', 'Histoire', 'Jeunesse', 'Informatique'] as $nom) {
            $c = (new Categorie())->setNom($nom)->setDescription("Livres de la catégorie $nom");
            $manager->persist($c);
            $cats[] = $c;
        }

        // 30 livres
        for ($i = 1; $i <= 30; $i++) {
            $l = (new Livre())
                ->setTitre("Livre numéro $i")
                ->setAuteur('Auteur ' . (($i % 6) + 1))
                ->setDescription("Description du livre $i.")
                ->setPrix(rand(10, 80) + 0.5)
                ->setStock(rand(0, 25))
                ->setLangue($i % 3 === 0 ? 'Anglais' : 'Français')
                ->setNbPages(rand(120, 600))
                ->setDatePublication(new \DateTimeImmutable('-' . rand(1, 2000) . ' days'))
                ->setCategorie($cats[$i % 5]);
            $manager->persist($l);
        }
        $manager->flush();
    }
}