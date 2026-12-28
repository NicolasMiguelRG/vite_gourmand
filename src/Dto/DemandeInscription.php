<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contient les données du formulaire d'inscription
 */
class DemandeInscription
{
    #[Assert\NotBlank(message: 'Erreur : saisissez votre nom.')]
    #[Assert\Length(max: 50, maxMessage: 'Erreur : le nom ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $nom = null;

    #[Assert\NotBlank(message: 'Erreur : saisissez votre prénom.')]
    #[Assert\Length(max: 50, maxMessage: 'Erreur : le prénom ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $prenom = null;

    #[Assert\NotBlank(message: 'Erreur : saisissez votre numéro de téléphone.')]
    #[Assert\Regex(pattern: '/^0[1-9]( ?[0-9]{2}){4}$/', message: 'Erreur : ce numéro de téléphone n\'est pas valide. Exemple : 06 12 34 56 78')]
    public ?string $telephone = null;

    #[Assert\NotBlank(message: 'Erreur : saisissez votre adresse mail.')]
    #[Assert\Length(max: 255, maxMessage: 'Erreur : l\'adresse mail ne doit pas dépasser {{ limit }} caractères.')]
    #[Assert\Email(mode: 'strict', message: 'Erreur : cette adresse mail n\'est pas valide. Exemple : nom@exemple.fr')]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Erreur : saisissez votre adresse.')]
    #[Assert\Length(max: 255, maxMessage: 'Erreur : l\'adresse ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $adresse = null;

    #[Assert\NotBlank(message: 'Erreur : saisissez votre code postal.')]
    #[Assert\Regex(pattern: '/^[0-9]{5}$/', message: 'Erreur : le code postal doit contenir 5 chiffres. Exemple : 33000')]
    public ?string $codePostal = null;

    #[Assert\NotBlank(message: 'Erreur : saisissez votre ville.')]
    #[Assert\Length(max: 100, maxMessage: 'Erreur : la ville ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $ville = null;

    #[Assert\NotBlank(message: 'Erreur : saisissez votre mot de passe.')]
    #[Assert\Length(min: 10, minMessage: 'Erreur : le mot de passe doit contenir au moins {{ limit }} caractères.')]
    #[Assert\Length(max: 4096, maxMessage: 'Erreur : le mot de passe est trop long')]
    #[Assert\Regex(pattern: '/[A-Z]/', message: 'Erreur : ajoutez au moins une majuscule.')]
    #[Assert\Regex(pattern: '/[a-z]/', message: 'Erreur : ajoutez au moins une minuscule.')]
    #[Assert\Regex(pattern: '/[0-9]/', message: 'Erreur : ajoutez au moins un chiffre.')]
    #[Assert\Regex(pattern: '/[^A-Za-z0-9\s]/', message: 'Erreur : ajoutez au moins un caractère spécial. Exemple : ! ? @ #')]
    public ?string $motDePasse = null;
}
