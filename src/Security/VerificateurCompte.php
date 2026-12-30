<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Vérifie qu'un compte a le droit de se connecter.
 */
final class VerificateurCompte implements UserCheckerInterface
{
    /**
     * Contrôle fait avant la vérification du mot de passe : rien à vérifier ici.
     *
     * @param UserInterface $user Le compte qui se connecte
     */
    public function checkPreAuth(UserInterface $user): void {}

    /**
     * Refuse un compte désactivé, une fois le mot de passe vérifié (RG-11).
     *
     * @param UserInterface $user Le compte qui se connecte
     * @param TokenInterface|null $token Les informations de la connexion en cours
     *
     * @throws CustomUserMessageAccountStatusException Si le compte est désactivé
     */
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof Utilisateur) {
            return;
        }
        if (!$user->isActif()) {
            throw new DisabledException();
        }
    }
}
