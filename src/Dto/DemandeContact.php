<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contient les données du formulaire de contact
 */
class DemandeContact
{
    #[Assert\NotBlank(message: 'Indiquez le titre de votre demande.')]
    #[Assert\Length(max: 150, maxMessage: 'Le titre ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $titre = null;

    #[Assert\NotBlank(message: 'Décrivez votre demande.')]
    #[Assert\Length(max: 2000, maxMessage: 'La description ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $description = null;

    #[Assert\NotBlank(message: 'Indiquez votre adresse mail.')]
    #[Assert\Email(mode: 'strict', message: 'Cette adresse mail n\'est pas valide. Exemple : nom@exemple.fr')]
    public ?string $email = null;
}
