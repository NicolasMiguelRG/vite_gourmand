<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Dto\DemandeInscription;
use App\Entity\Utilisateur;
use App\Form\InscriptionType;
use App\Repository\RoleRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Form\FormError;

final class InscriptionController extends AbstractController
{
    #[Route('/inscription', name: 'app_inscription')]
    public function inscrire(Request $request, UserPasswordHasherInterface $hacheur, RoleRepository $roleRepository, EntityManagerInterface $entityManager, UtilisateurRepository $utilisateurRepository, RateLimiterFactoryInterface $inscriptionLimiter): Response
    {


        $inscription = new DemandeInscription();
        $formulaire = $this->createForm(InscriptionType::class, $inscription);
        $formulaire->handleRequest($request);



        // Saisie envoyée et valide : on crée l'utilisateur
        if ($formulaire->isSubmitted() && $formulaire->isValid()) {

            // Limite de tentatives : freine la création de comptes par un robot
            $limite = $inscriptionLimiter->create($request->getClientIp());

            if (!$limite->consume()->isAccepted()) {
                $formulaire->addError(new FormError('Erreur : vous avez fait trop de tentatives. Réessayez dans une heure.'));

                return $this->render('inscription/inscription.html.twig', [
                    'formulaire' => $formulaire,
                ]);
            }

            // Une adresse mail ne peut avoir qu'un seul compte (RG-08)
            $compteExistant = $utilisateurRepository->findOneBy(['email' => $inscription->email]);

            if ($compteExistant === null) {

                $utilisateur = new Utilisateur();
                $utilisateur->setNom($inscription->nom);
                $utilisateur->setPrenom($inscription->prenom);
                $utilisateur->setEmail($inscription->email);
                $utilisateur->setTelephone($inscription->telephone);
                $utilisateur->setAdresse($inscription->adresse);
                $utilisateur->setCodePostal($inscription->codePostal);
                $utilisateur->setVille($inscription->ville);

                //Le mot de passe est haché : il n'est jamais enregistré en clair
                $utilisateur->setPassword($hacheur->hashPassword($utilisateur, $inscription->motDePasse));

                // Le rôle est choisi par le serveur, pas par le formulaire
                $utilisateur->setRole($roleRepository->findOneBy(['libelle' => 'ROLE_UTILISATEUR']));

                // Enregistre le compte en base
                $entityManager->persist($utilisateur);
                $entityManager->flush();
            }

            $this->addFlash('success', 'Vous allez recevoir un mail. Suivez ses instructions pour continuer.');

            return $this->redirectToRoute('app_accueil');
        }

        return $this->render('inscription/inscription.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
