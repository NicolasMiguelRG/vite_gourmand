<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contient le nouveau mot de passe 
 */
class NouveauMotDePasse
{
    #[Assert\NotBlank(message: 'Saisissez votre mot de passe.')]
    #[Assert\Length(min: 10, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.')]
    #[Assert\Length(max: 4096, maxMessage: 'Le mot de passe est trop long')]
    #[Assert\Regex(pattern: '/[A-Z]/', message: 'Ajoutez au moins une majuscule.')]
    #[Assert\Regex(pattern: '/[a-z]/', message: 'Ajoutez au moins une minuscule.')]
    #[Assert\Regex(pattern: '/[0-9]/', message: 'Ajoutez au moins un chiffre.')]
    #[Assert\Regex(pattern: '/[^A-Za-z0-9\s]/', message: 'Ajoutez au moins un caractère spécial. Exemple : ! ? @ #')]
    public ?string $motDePasse = null;
}
