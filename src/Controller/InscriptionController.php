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
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use App\Service\GestionJetons;


/**
 * Gère la création d'un compte.
 */
final class InscriptionController extends AbstractController
{
    /**
     * Affiche le formulaire d'inscription et traite son envoi.
     *
     * @param Request $request La requête, qui contient la saisie du visiteur
     * @param UserPasswordHasherInterface $hacheur L'outil qui hache le mot de passe
     * @param RoleRepository $roleRepository La lecture de la table des rôles
     * @param EntityManagerInterface $entityManager L'enregistrement en base
     * @param UtilisateurRepository $utilisateurRepository La lecture de la table des utilisateurs
     * @param RateLimiterFactoryInterface $inscriptionLimiter La limite de tentatives par visiteur
     * @param MailerInterface $mailer Le service d'envoi des mails
     * @param LoggerInterface $logErreur Le journal des erreurs
     * @param GestionJetons $gestionJetons La création du lien de confirmation
     *
     * @return Response La page d'inscription, ou une redirection après l'envoi
     */
    #[Route('/inscription', name: 'app_inscription')]
    public function inscrire(Request $request,
        UserPasswordHasherInterface $hacheur,
        RoleRepository $roleRepository,
        EntityManagerInterface $entityManager,
        UtilisateurRepository $utilisateurRepository,
        RateLimiterFactoryInterface $inscriptionLimiter,
        MailerInterface $mailer,
        LoggerInterface $logErreur,
        GestionJetons $gestionJetons
        ): Response {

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
                // Numéro enregistré sans espaces, quelle que soit la saisie
                $utilisateur->setTelephone(str_replace(' ', '', $inscription->telephone));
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

                // Lien de confirmation, valable 24 heures (RG-33)
                $code = $gestionJetons->creer($utilisateur, 'confirmation', '+24 hours');

                // Compte créé : on prépare le mail de bienvenue
                $mail = (new TemplatedEmail())
                    ->to($utilisateur->getEmail())
                    ->subject('Bienvenue chez Vite & Gourmand')
                    ->textTemplate('mails/bienvenue.txt.twig')
                    ->context(['compte' => $utilisateur, 'code' => $code]);
            } else {
                // adresse mail déjà utilisé : on prévient seulement le titulaire
                $mail = (new TemplatedEmail())
                    ->to($compteExistant->getEmail())
                    ->subject('Vous avez déjà un compte - Vite & Gourmand')
                    ->textTemplate('mails/deja_inscrit.txt.twig')
                    ->context(['compte' => $compteExistant]);


            }

            // Numéro de compte concerné : le compte existant, sinon le nouveau
            $compteId = ($compteExistant ?? $utilisateur)->getId();

            // Mail non envoyé : le compte reste créé, l'échec est noté dans le journal
            try {
                $mailer->send($mail);
            } catch (TransportExceptionInterface $e) {
                $logErreur->error('Inscription : échec de l\'envoi du mail.', [
                    'utilisateur_id' => $compteId,
                    'erreur' => $e->getMessage(),
                ]);
            }

            $this->addFlash('success', 'Vous allez recevoir un mail. Suivez ses instructions pour continuer.');

            return $this->redirectToRoute('app_accueil');
        }

        return $this->render('inscription/inscription.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
