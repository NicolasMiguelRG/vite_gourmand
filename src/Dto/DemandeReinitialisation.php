<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contient l'adresse mail saisie pour recevoir un lien de réinitialisation
 */
class DemandeReinitialisation
{
    #[Assert\NotBlank(message: 'Saisissez votre adresse mail.')]
    #[Assert\Length(max: 255, maxMessage: 'L\'adresse mail ne doit pas dépasser {{ limit }} caractères.')]
    #[Assert\Email(mode: 'strict', message: 'Cette adresse mail n\'est pas valide. Exemple : nom@exemple.fr')]
    public ?string $email = null;
}
