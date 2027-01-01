<?php

namespace App\Controller;

use App\Dto\DemandeReinitialisation;
use App\Dto\NouveauMotDePasse;
use App\Form\DemandeReinitialisationType;
use App\Form\NouveauMotDePasseType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\FormError;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use App\Repository\UtilisateurRepository;
use App\Service\GestionJetons;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Gère la réinitialisation du mot de passe.
 */
final class MotDePasseOublieController extends AbstractController
{
    /**
     * Affiche le formulaire de demande de lien et traite son envoi.
     *
     * @param Request $request La requête, qui contient la saisie du visiteur
     * @param RateLimiterFactoryInterface $motDePasseOublieLimiter La limite de demandes par visiteur
     * @param UtilisateurRepository $utilisateurRepository La lecture de la table des utilisateurs
     * @param GestionJetons $gestionJetons La création du lien
     * @param MailerInterface $mailer Le service d'envoi des mails
     * @param LoggerInterface $logErreur Le journal des erreurs
     *
     * @return Response La page de demande, ou une redirection après l'envoi
     */
    #[Route('/mot-de-passe-oublie', name: 'app_mot_de_passe_oublie')]
    public function demander(
        Request $request,
        RateLimiterFactoryInterface $motDePasseOublieLimiter,
        UtilisateurRepository $utilisateurRepository,
        GestionJetons $gestionJetons,
        MailerInterface $mailer,
        LoggerInterface $logErreur,
    ): Response {
        $demande = new DemandeReinitialisation();
        $formulaire = $this->createForm(DemandeReinitialisationType::class, $demande);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $limite = $motDePasseOublieLimiter->create($request->getClientIp());

            if (!$limite->consume()->isAccepted()) {
                $formulaire->addError(new FormError('Vous avez fait trop de demandes. Réessayez dans une heure.'));

                return $this->render('mot_de_passe_oublie/demande.html.twig', [
                    'formulaire' => $formulaire,
                ]);
            }

            $compte = $utilisateurRepository->findOneBy(['email' => $demande->email]);

            if ($compte !== null && $compte->isActif()) {
                $code = $gestionJetons->creer($compte, 'réinitialisation', '+1 hour');

                $mail = new TemplatedEmail()
                    ->to($compte->getEmail())
                    ->subject('Choisissez un nouveau mot de passe - Vite & Gourmand')
                    ->textTemplate('mails/mot_de_passe_oublie.txt.twig')
                    ->context(['compte' => $compte, 'code' => $code]);

                try {
                    $mailer->send($mail);
                } catch (TransportExceptionInterface $e) {
                    $logErreur->error('Mot de passe oublié : échec de l\'envoi du mail.', [
                        'utilisateur_id' => $compte->getId(),
                        'erreur' => $e->getMessage(),
                    ]);
                }
            }

            // Même message dans tous les cas : ne révèle pas si un compte existe
            $this->addFlash('success', 'Si un compte existe pour cette adresse, un lien vous a été envoyé.');

            return $this->redirectToRoute('app_connexion');
        }

        return $this->render('mot_de_passe_oublie/demande.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }

    /**
     * Retient le code du lien en session, puis le retire de l'adresse
     * 
     * @param string $code Le code contenu dans l'adresse
     * @param Request $request La requête, qui donne accès à la session
     * 
     * @return Response Une redirection vers la page du nouveau mot de passe
     */
    #[Route('/mot-de-passe-oublie/lien/{code}', name: 'app_lien_mot_de_passe')]
    public function ouvrirLien(string $code, Request $request): Response
    {
        $request->getSession()->set('code_reinitialisation', $code);

        return $this->redirectToRoute('app_nouveau_mot_de_passe');
    }

    /**
     * Affiche le formulaire du nouveau mot de passe et traite son envoi.
     * 
     * @param Request $request La requête, qui contient la saisie et donne accès à la session
     * @param GestionJetons $gestionJetons La vérification du lien 
     * @param UserPasswordHasherInterface $hacheur L'outil qui hache le mot de passe
     * @param EntityManagerInterface $entityManager L'enregistrement en base
     * @param MailerInterface $mailer Le service d'envoi des mails
     * @param LoggerInterface $logErreur Le journal des erreurs 
     * 
     * @return Response La page du nouveau mot de passe, ou une redirection vers la connexion
     * 
     */
    #[Route('/mot-de-passe-oublie/nouveau', name: 'app_nouveau_mot_de_passe')]
    public function choisir(
        Request $request,
        GestionJetons $gestionJetons,
        UserPasswordHasherInterface $hacheur,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer,
        LoggerInterface $logErreur,
    ): Response {
        $code = $request->getSession()->get('code_reinitialisation', '');

        $jeton = $gestionJetons->trouver($code, 'réinitialisation');

        if ($jeton === null) {

            $this->addFlash('danger', 'Ce lien n\'est plus valable. Faites une nouvelle demande.');

            return $this->redirectToRoute('app_connexion');
        }


        $nouveauMotDePasse = new NouveauMotDePasse();
        $formulaire = $this->createForm(NouveauMotDePasseType::class, $nouveauMotDePasse);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            $utilisateur = $jeton->getUtilisateur();
            $utilisateur->setPassword($hacheur->hashPassword($utilisateur, $nouveauMotDePasse->motDePasse));

            $jeton->setDateUtilisation(new \DateTimeImmutable());
            // Annule une demande de changement d'adresse mail en attente
            $gestionJetons->annuler($utilisateur, 'changement_email');
            $entityManager->flush();

            $request->getSession()->remove('code_reinitialisation');

            $mail = new TemplatedEmail()
                ->to($utilisateur->getEmail())
                ->subject('Votre mot de passe a été modifié - Vite & Gourmand')
                ->textTemplate('mails/mot_de_passe_modifie.txt.twig')
                ->context(['compte' => $utilisateur]);


            try {
                $mailer->send($mail);
            } catch (TransportExceptionInterface $e) {
                $logErreur->error('Mot de passe modifié : échec de l\'envoi du mail.', [
                    'utilisateur_id' => $utilisateur->getId(),
                    'erreur' => $e->getMessage(),
                ]);
            }
            $this->addFlash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');

            return $this->redirectToRoute('app_connexion');
        }

        return $this->render('mot_de_passe_oublie/nouveau.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
