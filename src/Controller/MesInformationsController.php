<?php

namespace App\Controller;

use App\Dto\ModificationInformations;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Utilisateur;
use App\Form\ModificationInformationsType;
use App\Repository\UtilisateurRepository;
use App\Service\GestionJetons;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use App\Dto\ChangementMotDePasse;
use App\Form\ChangementMotDePasseType;

final class MesInformationsController extends AbstractController
{
    /**
     * Affiche les informations de l'utilisateur connecté et enregistre ses modifications.
     *
     * @param Request $request La requête, qui contient la saisie de l'utilisateur
     * @param EntityManagerInterface $entityManager L'enregistrement en base
     * @param UserPasswordHasherInterface $hacheur L'outil qui vérifie le mot de passe actuel
     * @param UtilisateurRepository $utilisateurRepository La lecture de la table des utilisateurs
     * @param GestionJetons $gestionJetons La création du lien de confirmation
     * @param MailerInterface $mailer Le service d'envoi des mails
     * @param LoggerInterface $logErreur Le journal des erreurs
     * @param RateLimiterFactoryInterface $changementEmailLimiter La limite de demandes de changement d'adresse mail
     * @param RateLimiterFactoryInterface $changementMotDePasseLimiter La limite d'essais de changement de mot de passe
     *
     * @return Response La page « Mes informations », ou une redirection après l'enregistrement
     */
    #[Route('/espace/utilisateur/informations', name: 'app_espace_informations')]
    public function modifier(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $hacheur,
        UtilisateurRepository $utilisateurRepository,
        GestionJetons $gestionJetons,
        MailerInterface $mailer,
        LoggerInterface $logErreur,
        RateLimiterFactoryInterface $changementEmailLimiter,
        RateLimiterFactoryInterface $changementMotDePasseLimiter,
    ): Response {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $this->getUser();

        $informations = new ModificationInformations();
        $informations->nom = $utilisateur->getNom();
        $informations->prenom = $utilisateur->getPrenom();
        $informations->telephone = $utilisateur->getTelephone();
        $informations->email = $utilisateur->getEmail();
        $informations->adresse = $utilisateur->getAdresse();
        $informations->codePostal = $utilisateur->getCodePostal();
        $informations->ville = $utilisateur->getVille();

        $formulaire = $this->createForm(ModificationInformationsType::class, $informations);
        $formulaire->handleRequest($request);

        $changement = new ChangementMotDePasse();
        $formulaireMotDePasse = $this->createForm(ChangementMotDePasseType::class, $changement);
        $formulaireMotDePasse->handleRequest($request);

        if ($formulaire->isSubmitted() && $formulaire->isValid()) {

            if ($informations->email !== $utilisateur->getEmail()) {

                $limite = $changementEmailLimiter->create($request->getClientIp());

                if (!$limite->consume()->isAccepted()) {
                    $formulaire->get('email')->addError(new FormError('Vous avez fait trop de tentatives. Réessayez dans une heure.'));

                    return $this->render('mes_informations/index.html.twig', [
                        'formulaire' => $formulaire,
                        'formulaireMotDePasse' => $formulaireMotDePasse,
                    ]);
                }

                if ($informations->motDePasseActuel === null || !$hacheur->isPasswordValid($utilisateur, $informations->motDePasseActuel)) {

                    $formulaire->get('motDePasseActuel')->addError(new FormError('Le mot de passe actuel est manquant ou incorrect.'));

                    return $this->render('mes_informations/index.html.twig', [
                        'formulaire' => $formulaire,
                        'formulaireMotDePasse' => $formulaireMotDePasse,
                    ]);
                }

                $compteExistant = $utilisateurRepository->findOneBy(['email' => $informations->email]);

                if ($compteExistant === null) {

                    $code = $gestionJetons->creer($utilisateur, 'changement_email', '24 hours', $informations->email);

                    $mail = (new TemplatedEmail())
                        ->to($informations->email)
                        ->subject('Confirmez votre nouvelle adresse mail - Vite & Gourmand')
                        ->textTemplate('mails/changement_email.txt.twig')
                        ->context(['compte' => $utilisateur, 'code' => $code]);
                } else {
                    $formulaire->get('email')->addError(new FormError('Ce changement est impossible avec cette adresse mail. Essayez avec une autre.'));

                    return $this->render('mes_informations/index.html.twig', [
                        'formulaire' => $formulaire,
                        'formulaireMotDePasse' => $formulaireMotDePasse,
                    ]);
                }

                $alerte = (new TemplatedEmail())
                    ->to($utilisateur->getEmail())
                    ->subject('Changement d\'adresse mail demandé - Vite & Gourmand')
                    ->textTemplate('mails/alerte_changement_email.txt.twig')
                    ->context(['compte' => $utilisateur]);

                try {
                    $mailer->send($mail);
                    $mailer->send($alerte);
                } catch (TransportExceptionInterface $e) {
                    $logErreur->error('Changement d\'adresse mail : échec de l\'envoi du mail.', [
                        'utilisateur_id' => $utilisateur->getId(),
                        'erreur' => $e->getMessage(),
                    ]);
                }

                $this->addFlash('warning', 'Cliquez sur le lien envoyé à votre nouvelle adresse mail pour la confirmer. En attendant, votre adresse mail actuelle reste active.');
            }

            $utilisateur->setNom($informations->nom);
            $utilisateur->setPrenom($informations->prenom);
            $utilisateur->setTelephone(str_replace(' ', '', $informations->telephone));
            $utilisateur->setAdresse($informations->adresse);
            $utilisateur->setCodePostal($informations->codePostal);
            $utilisateur->setVille($informations->ville);

            $entityManager->flush();

            if ($utilisateur->getEmail() === $informations->email) {
                $this->addFlash('success', 'Vos informations ont été enregistrées.');
            }

            return $this->redirectToRoute('app_espace_informations');
        }

        if ($formulaireMotDePasse->isSubmitted() && $formulaireMotDePasse->isValid()) {

            $limite = $changementMotDePasseLimiter->create($request->getClientIp());

            if (!$limite->consume()->isAccepted()) {
                $formulaireMotDePasse->get('motDePasseActuel')->addError(new FormError('Vous avez fait trop de tentatives. Réessayez dans une heure.'));
            } elseif (!$hacheur->isPasswordValid($utilisateur, $changement->motDePasseActuel)) {
                $formulaireMotDePasse->get('motDePasseActuel')->addError(new FormError('Le mot de passe actuel est incorrect.'));
            } else {
                $utilisateur->setPassword($hacheur->hashPassword($utilisateur, $changement->motDePasse));

                // Annule une demande de changement d'adresse mail en attente
                $gestionJetons->annuler($utilisateur, 'changement_email');

                $entityManager->flush();

                $mail = (new TemplatedEmail())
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

                $this->addFlash('success', 'Votre mot de passe a été modifié.');

                return $this->redirectToRoute('app_espace_informations');
            }
        }

        return $this->render('mes_informations/index.html.twig', [
            'formulaire' => $formulaire,
            'formulaireMotDePasse' => $formulaireMotDePasse,
        ]);
    }
}
