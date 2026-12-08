# Librairie en ligne (Symfony 6.4)

Boutique de livres avec tableau de bord administrateur.
Projet de la matière « Développement des applications sécurisées ».

**Site en ligne :** https://librairie-bejaoui.alwaysdata.net

## Fonctionnalités

**Côté client** : inscription, connexion (« se souvenir de moi », mot de passe oublié),
catalogue avec recherche, filtres, tri et pagination, panier, validation de commande,
« Mes commandes » avec annulation, modification du profil.

**Côté administration** (`/admin`) : gestion des livres (avec envoi de couverture),
des catégories, des commandes (filtres, changement de statut), des clients,
statistiques et graphiques.

## Sécurité

- XSS : échappement automatique de Twig, en-têtes CSP
- Injection SQL : Doctrine et requêtes paramétrées
- CSRF : jetons sur tous les formulaires et actions sensibles
- Authentification : mots de passe hashés, limitation des tentatives de connexion
- Autorisation : accès `/admin` réservé aux administrateurs, `CommandeVoter` (un client ne voit que ses commandes)
- Envoi de fichiers : contrôle du type et de la taille, nom aléatoire
- Cookies HttpOnly et SameSite, pages d'erreur personnalisées, journal des actions admin

## Installation locale

1. `composer install`
2. Créer `.env.local` :
   `DATABASE_URL="mysql://root:@127.0.0.1:3306/librairie?serverVersion=8.0.30&charset=utf8mb4"`
3. `php bin/console doctrine:database:create`
4. `php bin/console doctrine:migrations:migrate`
5. `php bin/console doctrine:fixtures:load`
6. `symfony server:start`

Site : http://127.0.0.1:8000

## Comptes de démonstration (installation locale uniquement)

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | admin@librairie.tn | Admin#2026 |
| Client | client@librairie.tn | Client#2026 |

## Tests

`php bin/phpunit` (nécessite une base `librairie_test`).

## Technologies

Symfony 6.4, Doctrine ORM, Twig, Bootstrap 5 (template Bookly), SB Admin 2 (MIT), Chart.js,
KnpPaginator, MySQL.