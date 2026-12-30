<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EspaceUtilisateurController extends AbstractController
{
    /**
     * Affiche la page d'accueil de l'espace utilisateur. 
     * 
     * @return Response La page de l'espace utilisateur
     */
    #[Route('/espace/utilisateur', name: 'app_espace_utilisateur')]
    public function afficher(): Response
    {
        return $this->render('espace_utilisateur/index.html.twig');
    }
}
