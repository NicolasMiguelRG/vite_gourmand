<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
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
     *  Refuse un compte désactivé (RG-11) ou non confirmé (RG-33), une fois le mot de passe vérifié.
     *
     * @param UserInterface $user Le compte qui se connecte
     * @param TokenInterface|null $token Les informations de la connexion en cours
     *
     * @throws DisabledException Si le compte est désactivé
     * @throws CustomUserMessageAccountStatusException si l'adresse mail n'est pas confirmée (RG-33)
     */
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof Utilisateur) {
            return;
        }
        if (!$user->isActif()) {
            throw new DisabledException();
        }
        if ($user->getDateConfirmation() === null) {
            throw new CustomUserMessageAccountStatusException('Votre adresse mail n\'est pas encore confirmée. Cliquez sur le lien reçu par mail pour activer votre compte.');
        }
    }
}
