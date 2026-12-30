<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EspaceController extends AbstractController
{
    /**
     * Envoie le compte connecté vers l'espace qui correspond à son rôle.
     * 
     * @return Response La redirection vers le bon espace
     */
    #[Route('/espace', name: 'app_espace')]
    public function rediriger(): Response
    {
        switch ($this->getUser()->getRoles()[0]) {
            case 'ROLE_ADMINISTRATEUR':
                return $this->redirectToRoute('app_espace_administrateur');
            case 'ROLE_EMPLOYE':
                return $this->redirectToRoute('app_espace_employe');
            default:
                return $this->redirectToRoute('app_espace_utilisateur');
        }
    }
}
