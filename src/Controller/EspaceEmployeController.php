<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EspaceEmployeController extends AbstractController
{
    /**
     * Affiche la page d'accueil de l'espace employé. 
     * 
     * @return Response La page de l'espace employé
     */
    #[Route('/espace/employe', name: 'app_espace_employe')]
    public function afficher(): Response
    {
        return $this->render('espace_employe/index.html.twig');
    }
}
