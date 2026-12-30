<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;

class ConnexionController extends AbstractController
{
    /**
     * Affiche la page de connexion. La vérification du mot de passe est faite par Symfony.
     * 
     * @param AuthenticationUtils $authenticationUtils La dernière erreur et la dernière adresse mail saisie
     * 
     * @return Response La page de connexion, ou une redirection si le compte est déjà connecté
     */
    #[Route(path: '/connexion', name: 'app_connexion')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Déjà connecté : direction son espace
        if ($this->getUser()) {
            return $this->redirectToRoute('app_espace');
        }


        // Erreur de la dernière tentative, s'il y en a une 
        $error = $authenticationUtils->getLastAuthenticationError();

        // Adresse mail déjà saisie, pour ne pas la retaper
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('connexion/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
            // Vrai si le compte attend sa confirmation : affiche le bouton de renvoi
            'compte_non_confirme' => $error instanceof CustomUserMessageAccountStatusException,
        ]);
    }

    /**
     * Déclare l'adresse de déconnexion. Symfony l'intercepte et ferme la session : ce code n'est jamais exécuté. 
     * 
     * @throws \LogicException Si la déconnexion n'est pas réglée dans security.yaml
     */
    #[Route(path: '/deconnexion', name: 'app_deconnexion')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
