<?php

namespace App\Repository;

use App\Entity\Commande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /**
     * Commandes filtrées par statut, période et client (dashboard admin).
     *
     * @return Commande[]
     */
    public function findByFilters(?string $statut, ?string $du, ?string $au, ?string $client): array
    {
        $qb = $this->createQueryBuilder('c')
            ->join('c.user', 'u')
            ->addSelect('u')
            ->orderBy('c.dateCommande', 'DESC');

        if ($statut) {
            $qb->andWhere('c.statut = :statut')->setParameter('statut', $statut);
        }

        if ($du && ($dateDu = \DateTimeImmutable::createFromFormat('Y-m-d', $du))) {
            $qb->andWhere('c.dateCommande >= :du')->setParameter('du', $dateDu->setTime(0, 0));
        }

        if ($au && ($dateAu = \DateTimeImmutable::createFromFormat('Y-m-d', $au))) {
            // jusqu'à la fin de la journée choisie
            $qb->andWhere('c.dateCommande < :au')->setParameter('au', $dateAu->setTime(0, 0)->modify('+1 day'));
        }

        if ($client) {
            $qb->andWhere('u.nom LIKE :client OR u.prenom LIKE :client OR u.email LIKE :client')
               ->setParameter('client', '%' . $client . '%');
        }

        return $qb->getQuery()->getResult();
    }
}