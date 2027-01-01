<?php

namespace App\Controller;

use App\Service\GestionJetons;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use App\Repository\UtilisateurRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;

/**
 * Gère la confirmation de l'adresse mail. 
 */
final class ConfirmationController extends AbstractController
{
    /**
     * Active le compte lié au lien reçu par mail. 
     * 
     * @param string $code Le code contenu dans le lien
     * @param GestionJetons $gestionJetons La vérification du lien
     * @param EntityManagerInterface $entityManager L'enregistrement en base
     * 
     * @return Response Une redirection vers la page de connexion
     */
    #[Route('/inscription/confirmation/{code}', name: 'app_confirmation')]
    public function confirmer(
        string $code,
        GestionJetons $gestionJetons,
        EntityManagerInterface $entityManager
    ): Response {
        // Chercher le jeton lié à ce code
        $jeton = $gestionJetons->trouver($code, 'confirmation');

        //Jeton inconnu, déjà utilisé ou expiré
        if ($jeton === null) {

            $this->addFlash('danger', 'Ce lien n\'est plus valable. Connectez-vous : si votre compte n\'est pas encore actif, vous pourrez recevoir un nouveau lien.');

            return $this->redirectToRoute('app_connexion');
        }

        $maintenant = new \DateTimeImmutable();

        // Active le compte lié au jeton
        $jeton->getUtilisateur()->setDateConfirmation($maintenant);

        // Usage unique : ce lien ne fonctionnera plus (RG-33)
        $jeton->setDateUtilisation($maintenant);

        // Objets déjà connus de Doctrine : flush suffit
        $entityManager->flush();

        $this->addFlash('success', 'Votre compte est maintenant actif. Vous pouvez vous connecter.');

        return $this->redirectToRoute('app_connexion');
    }

    /**
     * Envoie un nouveau lien de confirmation au compte qui vient d'essayer de se connecter.
     *
     * @param Request $request La requête, pour l'adresse IP du visiteur
     * @param AuthenticationUtils $authenticationUtils La dernière adresse mail saisie à la connexion
     * @param UtilisateurRepository $utilisateurRepository La lecture de la table des utilisateurs
     * @param RateLimiterFactoryInterface $nouveauLienLimiter La limite de demandes par visiteur
     * @param GestionJetons $gestionJetons La création du lien
     * @param MailerInterface $mailer Le service d'envoi des mails
     * @param LoggerInterface $logErreur Le journal des erreurs
     *
     * @return Response Une redirection vers la page de connexion
     */
    #[Route('/inscription/nouveau-lien', name: 'app_nouveau_lien', methods: ['POST'])]
    #[IsCsrfTokenValid('nouveau_lien')]
    public function renvoyer(
        Request $request,
        AuthenticationUtils $authenticationUtils,
        UtilisateurRepository $utilisateurRepository,
        RateLimiterFactoryInterface $nouveauLienLimiter,
        GestionJetons $gestionJetons,
        MailerInterface $mailer,
        LoggerInterface $logErreur,
    ): Response {

        // Limite les demandes : empêche l'envoi de mails en masse 
        $limite = $nouveauLienLimiter->create($request->getClientIp());

        if (!$limite->consume()->isAccepted()) {
            $this->addFlash('danger', 'Vous avez fait trop de demandes. Réessayez dans une heure.');
            return $this->redirectToRoute('app_connexion');
        }

        // Compte lié à la dernière adresse mail saisie à la connexion
        $compte = $utilisateurRepository->findOneBy(['email' => $authenticationUtils->getLastUsername()]);

        // Seul un compte existant, actif et non confirmé reçoit un nouveau lien
        if ($compte !== null && $compte->getDateConfirmation() === null && $compte->isActif()) {

            // Nouveau lien, valable 24 heures : il annule le précédent (RG-33)
            $code = $gestionJetons->creer($compte, 'confirmation', '+24 hours');

            $mail = (new TemplatedEmail())
                ->to($compte->getEmail())
                ->subject('Votre nouveau lien de confirmation - Vite & Gourmand')
                ->textTemplate('mails/nouveau_lien.txt.twig')
                ->context(['compte' => $compte, 'code' => $code]);

            // Mail non envoyé : l'échec est noté dans le journal
            try {
                $mailer->send($mail);
            } catch (TransportExceptionInterface $e) {
                $logErreur->error('Nouveau lien : échec de l\'envoi du mail.', [
                    'utilisateur_id' => $compte->getId(),
                    'erreur' => $e->getMessage(),
                ]);
            }
        }

        $this->addFlash('success', 'Si votre compte attend sa confirmation, vous allez recevoir un nouveau lien par mail.');

        return $this->redirectToRoute('app_connexion');
    }


    /**
     * Remplace l'adresse mail du compte lié au lien reçu par mail.
     *
     * @param string $code Le code contenu dans le lien
     * @param UtilisateurRepository $utilisateurRepository La lecture de la table des utilisateurs
     * @param GestionJetons $gestionJetons La vérification du lien
     * @param EntityManagerInterface $entityManager L'enregistrement en base
     *
     * @return Response Une redirection vers la page « Mes informations »
     */
    #[Route('/changement-email/{code}', name: 'app_confirmation_email')]
    public function confirmerEmail(
        string $code,
        UtilisateurRepository $utilisateurRepository,
        GestionJetons $gestionJetons,
        EntityManagerInterface $entityManager,
    ): Response {

        $jeton = $gestionJetons->trouver($code, 'changement_email');

        if ($jeton === null || $utilisateurRepository->findOneBy(['email' => $jeton->getNouvelEmail()]) !== null) {

            $this->addFlash('danger', 'Ce lien n\'est plus valable. Faites une nouvelle demande.');

            return $this->redirectToRoute('app_espace_informations');
        }

        $jeton->getUtilisateur()->setEmail($jeton->getNouvelEmail());

        $maintenant = new \DateTimeImmutable();
        $jeton->setDateUtilisation($maintenant);

        $entityManager->flush();

        $this->addFlash('success', 'Votre nouvelle adresse mail est confirmée. Utilisez-la pour vous connecter.');
        return $this->redirectToRoute('app_espace_informations');
    }
}
