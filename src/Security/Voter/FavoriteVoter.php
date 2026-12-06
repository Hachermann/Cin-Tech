<?php

namespace App\Security\Voter;

use App\Entity\Favorite;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Anti-IDOR : seul le propriétaire d'un favori peut le modifier.
 * Changer l'ID dans l'URL pour viser le favori d'un autre utilisateur renvoie une 403.
 *
 * @extends Voter<string, Favorite>
 */
final class FavoriteVoter extends Voter
{
    public const EDIT = 'FAVORITE_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::EDIT && $subject instanceof Favorite;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Favorite $subject */
        return $subject->getOwner()?->getId() === $user->getId();
    }
}
