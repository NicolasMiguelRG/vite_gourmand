<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contient les données du formulaire de contact
 */
class DemandeContact
{
    #[Assert\NotBlank(message: 'Erreur : indiquez le titre de votre demande.')]
    #[Assert\Length(max: 150, maxMessage: 'Erreur : le titre ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $titre = null;

    #[Assert\NotBlank(message: 'Erreur : décrivez votre demande.')]
    #[Assert\Length(max: 2000, maxMessage: 'Erreur : la description ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $description = null;

    #[Assert\NotBlank(message: 'Erreur : indiquez votre adresse mail.')]
    #[Assert\Email(mode: 'strict', message: 'Erreur : cette adresse mail n\'est pas valide. Exemple : nom@exemple.fr')]
    public ?string $email = null;
}
