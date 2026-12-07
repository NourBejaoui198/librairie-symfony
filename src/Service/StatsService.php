<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Livre;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class StatsService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** Chiffre d'affaires entre deux dates (commandes annulées exclues). */
    private function chiffreAffaires(\DateTimeImmutable $debut, \DateTimeImmutable $fin): float
    {
        $total = $this->em->createQueryBuilder()
            ->select('COALESCE(SUM(c.total), 0)')
            ->from(Commande::class, 'c')
            ->where('c.statut != :annulee')
            ->andWhere('c.dateCommande >= :debut')
            ->andWhere('c.dateCommande < :fin')
            ->setParameter('annulee', Commande::STATUT_ANNULEE)
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $total;
    }

    public function caJour(): float
    {
        $debut = new \DateTimeImmutable('today');

        return $this->chiffreAffaires($debut, $debut->modify('+1 day'));
    }

    public function caMois(): float
    {
        $debut = (new \DateTimeImmutable('first day of this month'))->setTime(0, 0);

        return $this->chiffreAffaires($debut, $debut->modify('+1 month'));
    }

    public function caAnnee(): float
    {
        $debut = (new \DateTimeImmutable(date('Y') . '-01-01'))->setTime(0, 0);

        return $this->chiffreAffaires($debut, $debut->modify('+1 year'));
    }

    /** Clés « 2026-12 » des $n derniers mois, valeurs à 0. */
    private function derniersMois(int $n): array
    {
        $premier = (new \DateTimeImmutable('first day of this month'))->setTime(0, 0);
        $mois = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $mois[$premier->modify("-$i months")->format('Y-m')] = 0;
        }

        return $mois;
    }

    private function formatMois(array $mois): array
    {
        $labels = [];
        foreach (array_keys($mois) as $cle) {
            [$annee, $m] = explode('-', $cle);
            $labels[] = $m . '/' . $annee;
        }

        return ['labels' => $labels, 'values' => array_values($mois)];
    }

    /** Chiffre d'affaires par mois sur les $n derniers mois. */
    public function caParMois(int $n = 12): array
    {
        $mois = $this->derniersMois($n);
        $debut = new \DateTimeImmutable(array_key_first($mois) . '-01');

        $rows = $this->em->createQueryBuilder()
            ->select('c.dateCommande AS date, c.total AS total')
            ->from(Commande::class, 'c')
            ->where('c.statut != :annulee')
            ->andWhere('c.dateCommande >= :debut')
            ->setParameter('annulee', Commande::STATUT_ANNULEE)
            ->setParameter('debut', $debut)
            ->getQuery()
            ->getArrayResult();

        foreach ($rows as $row) {
            $cle = $row['date']->format('Y-m');
            if (isset($mois[$cle])) {
                $mois[$cle] += $row['total'];
            }
        }

        return $this->formatMois(array_map(fn ($v) => round($v, 2), $mois));
    }

    /** Nombre de commandes pour chaque statut (même à 0). */
    public function commandesParStatut(): array
    {
        $comptes = array_fill_keys(Commande::STATUTS, 0);

        $rows = $this->em->createQueryBuilder()
            ->select('c.statut AS statut, COUNT(c.id) AS nb')
            ->from(Commande::class, 'c')
            ->groupBy('c.statut')
            ->getQuery()
            ->getArrayResult();

        foreach ($rows as $row) {
            $comptes[$row['statut']] = (int) $row['nb'];
        }

        return ['labels' => array_keys($comptes), 'values' => array_values($comptes)];
    }

    /** Livres les plus vendus (quantités, commandes annulées exclues). */
    public function topLivres(int $limite = 5): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('l.titre AS label, SUM(lc.quantite) AS total')
            ->from(LigneCommande::class, 'lc')
            ->join('lc.livre', 'l')
            ->join('lc.commande', 'c')
            ->where('c.statut != :annulee')
            ->setParameter('annulee', Commande::STATUT_ANNULEE)
            ->groupBy('l.id')
            ->addGroupBy('l.titre')
            ->orderBy('total', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getArrayResult();

        return [
            'labels' => array_column($rows, 'label'),
            'values' => array_map('intval', array_column($rows, 'total')),
        ];
    }

    /** Ventes (en DT) par catégorie. */
    public function ventesParCategorie(): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('cat.nom AS label, SUM(lc.quantite * lc.prixUnitaire) AS total')
            ->from(LigneCommande::class, 'lc')
            ->join('lc.livre', 'l')
            ->join('l.categorie', 'cat')
            ->join('lc.commande', 'c')
            ->where('c.statut != :annulee')
            ->setParameter('annulee', Commande::STATUT_ANNULEE)
            ->groupBy('cat.id')
            ->addGroupBy('cat.nom')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return [
            'labels' => array_column($rows, 'label'),
            'values' => array_map(fn ($v) => round((float) $v, 2), array_column($rows, 'total')),
        ];
    }

    /** Nouveaux clients (hors administrateurs) par mois. */
    public function nouveauxClientsParMois(int $n = 12): array
    {
        $mois = $this->derniersMois($n);
        $debut = new \DateTimeImmutable(array_key_first($mois) . '-01');

        $rows = $this->em->createQueryBuilder()
            ->select('u.createdAt AS date, u.roles AS roles')
            ->from(User::class, 'u')
            ->where('u.createdAt >= :debut')
            ->setParameter('debut', $debut)
            ->getQuery()
            ->getArrayResult();

        foreach ($rows as $row) {
            if (in_array('ROLE_ADMIN', $row['roles'], true)) {
                continue;
            }
            $cle = $row['date']->format('Y-m');
            if (isset($mois[$cle])) {
                ++$mois[$cle];
            }
        }

        return $this->formatMois($mois);
    }

    /** @return Livre[] livres en rupture ou à stock faible */
    public function livresStockFaible(int $seuil = 5): array
    {
        return $this->em->createQueryBuilder()
            ->select('l')
            ->from(Livre::class, 'l')
            ->where('l.stock <= :seuil')
            ->setParameter('seuil', $seuil)
            ->orderBy('l.stock', 'ASC')
            ->addOrderBy('l.titre', 'ASC')
            ->getQuery()
            ->getResult();
    }
}