<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contient les données du formulaire d'inscription
 */
class DemandeInscription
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

    #[Assert\NotBlank(message: 'Saisissez votre mot de passe.')]
    #[Assert\Length(min: 10, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.')]
    #[Assert\Length(max: 4096, maxMessage: 'Le mot de passe est trop long')]
    #[Assert\Regex(pattern: '/[A-Z]/', message: 'Ajoutez au moins une majuscule.')]
    #[Assert\Regex(pattern: '/[a-z]/', message: 'Ajoutez au moins une minuscule.')]
    #[Assert\Regex(pattern: '/[0-9]/', message: 'Ajoutez au moins un chiffre.')]
    #[Assert\Regex(pattern: '/[^A-Za-z0-9\s]/', message: 'Ajoutez au moins un caractère spécial. Exemple : ! ? @ #')]
    public ?string $motDePasse = null;
}
