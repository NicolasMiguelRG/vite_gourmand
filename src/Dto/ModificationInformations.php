<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contient les données du formulaire Mes informations
 */
class ModificationInformations
{
    #[Assert\NotBlank(message: 'Saisissez votre nom.')]
    #[Assert\Length(max: 50, maxMessage: 'Le nom ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $nom = null;

    #[Assert\NotBlank(message: 'Saisissez votre prénom.')]
    #[Assert\Length(max: 50, maxMessage: 'Le prénom ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $prenom = null;

    #[Assert\NotBlank(message: 'Saisissez votre numéro de téléphone.')]
    #[Assert\Regex(pattern: '/^0[1-9]( ?[0-9]{2}){4}$/', message: 'Ce numéro de téléphone n\'est pas valide. Exemple : 06 12 34 56 78')]
    public ?string $telephone = null;

    #[Assert\NotBlank(message: 'Saisissez votre adresse mail.')]
    #[Assert\Length(max: 255, maxMessage: 'L\'adresse mail ne doit pas dépasser {{ limit }} caractères.')]
    #[Assert\Email(mode: 'strict', message: 'Cette adresse mail n\'est pas valide. Exemple : nom@exemple.fr')]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Saisissez votre adresse.')]
    #[Assert\Length(max: 255, maxMessage: 'L\'adresse ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $adresse = null;

    #[Assert\NotBlank(message: 'Saisissez votre code postal.')]
    #[Assert\Regex(pattern: '/^[0-9]{5}$/', message: 'Le code postal doit contenir 5 chiffres. Exemple : 33000')]
    public ?string $codePostal = null;

    #[Assert\NotBlank(message: 'Saisissez votre ville.')]
    #[Assert\Length(max: 100, maxMessage: 'La ville ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $ville = null;

    //Vérifié dans le contrôleur : obligatoire seulement si l'adresse mail change
    public ?string $motDePasseActuel = null;
}
