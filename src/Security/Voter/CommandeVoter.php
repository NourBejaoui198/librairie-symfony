<?php

namespace App\Security\Voter;

use App\Entity\Commande;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class CommandeVoter extends Voter
{
    public const VIEW = 'COMMANDE_VIEW';
    public const CANCEL = 'COMMANDE_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CANCEL], true) && $subject instanceof Commande;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User || !$subject instanceof Commande) {
            return false;
        }

        // Anti-IDOR : seul le propriétaire de la commande y accède
        if ($subject->getUser()?->getId() !== $user->getId()) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => true,
            // RG6 : plus d'annulation une fois la commande expédiée ou livrée
            self::CANCEL => in_array(
                $subject->getStatut(),
                [Commande::STATUT_EN_ATTENTE, Commande::STATUT_CONFIRMEE],
                true
            ),
            default => false,
        };
    }
}