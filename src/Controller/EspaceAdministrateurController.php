<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EspaceAdministrateurController extends AbstractController
{
    /**
     * Affiche la page d'accueil de l'espace administrateur.
     * 
     * @return Response La page de l'espace administrateur
     */
    #[Route('/espace/administrateur', name: 'app_espace_administrateur')]
    public function afficher(): Response
    {
        return $this->render('espace_administrateur/index.html.twig');
    }
}
