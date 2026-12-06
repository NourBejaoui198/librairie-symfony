<?php

namespace App\Repository;

use App\Entity\LigneCommande;
use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * Catalogue : recherche par mot-clé, filtres et tri.
     * Toutes les valeurs passent par setParameter (pas d'injection SQL).
     */
    public function queryCatalogue(array $f): QueryBuilder
    {
        $qb = $this->createQueryBuilder('l')
            ->join('l.categorie', 'c')
            ->addSelect('c');

        if (!empty($f['q'])) {
            $qb->andWhere('l.titre LIKE :q OR l.auteur LIKE :q')
               ->setParameter('q', '%' . $f['q'] . '%');
        }
        if (!empty($f['categorie']) && ctype_digit((string) $f['categorie'])) {
            $qb->andWhere('c.id = :cat')->setParameter('cat', (int) $f['categorie']);
        }
        if (!empty($f['auteur'])) {
            $qb->andWhere('l.auteur = :auteur')->setParameter('auteur', $f['auteur']);
        }
        if (!empty($f['langue'])) {
            $qb->andWhere('l.langue = :langue')->setParameter('langue', $f['langue']);
        }
        if (isset($f['prixMin']) && is_numeric($f['prixMin'])) {
            $qb->andWhere('l.prix >= :pmin')->setParameter('pmin', (float) $f['prixMin']);
        }
        if (isset($f['prixMax']) && is_numeric($f['prixMax'])) {
            $qb->andWhere('l.prix <= :pmax')->setParameter('pmax', (float) $f['prixMax']);
        }
        if (!empty($f['disponible'])) {
            $qb->andWhere('l.stock > 0');
        }

        // Tri : liste blanche, jamais de valeur utilisateur dans la requête
        switch ($f['tri'] ?? '') {
            case 'prix_asc':
                $qb->orderBy('l.prix', 'ASC');
                break;
            case 'prix_desc':
                $qb->orderBy('l.prix', 'DESC');
                break;
            case 'popularite':
                $qb->addSelect('(SELECT COALESCE(SUM(lc.quantite), 0) FROM ' . LigneCommande::class . ' lc WHERE lc.livre = l) AS HIDDEN popularite')
                   ->orderBy('popularite', 'DESC');
                break;
            default: // date
                $qb->orderBy('l.id', 'DESC');
        }

        return $qb;
    }

    /** @return Livre[] */
    public function findRecents(int $limit): array
    {
        return $this->createQueryBuilder('l')
            ->orderBy('l.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return Livre[] */
    public function findMeilleuresVentes(int $limit): array
    {
        return $this->createQueryBuilder('l')
            ->innerJoin(LigneCommande::class, 'lc', 'WITH', 'lc.livre = l')
            ->addSelect('SUM(lc.quantite) AS HIDDEN total')
            ->groupBy('l.id')
            ->orderBy('total', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return string[] */
    public function findAuteurs(): array
    {
        $rows = $this->createQueryBuilder('l')
            ->select('DISTINCT l.auteur')
            ->orderBy('l.auteur', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_column($rows, 'auteur');
    }
}