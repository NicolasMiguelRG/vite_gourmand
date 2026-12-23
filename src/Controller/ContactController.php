<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Dto\DemandeContact;
use App\Form\ContactType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Gère la page de contact.
 */
final class ContactController extends AbstractController
{
    /** L'adresse de l'entreprise, qui reçoit les demandes de contact. */
    private const MAIL_CONTACT = 'vitegourmand.demo+contact@gmail.com';

    /**
     * Affiche le formulaire de contact et traite son envoi.
     * 
     * @param Request $request La requête, qui contient la saisie du visiteur
     * 
     * @param MailerInterface $mailer Le service d'envoi des mails
     * 
     * @param LoggerInterface $logErreur Le journal des erreurs
     * 
     * @return Response La page de contact, ou une redirection après l'envoi
     */
    #[Route('/contact', name: 'app_contact')]
    public function contacter(Request $request, MailerInterface $mailer, LoggerInterface $logErreur): Response
    {
        $contact = new DemandeContact();
        $formulaire = $this->createForm(ContactType::class, $contact);

        // Remplit l'objet avec la saisie du visiteur, si le formulaire a été envoyé
        $formulaire->handleRequest($request);

        // Formulaire envoyé et toutes les contraintes respectées
        if ($formulaire->isSubmitted() && $formulaire->isValid()) {

            // Compose le mail avec la saisie du visiteur
            $mail = (new Email())
                ->to(self::MAIL_CONTACT)
                ->replyTo($contact->email)
                ->subject('Contact : ' . $contact->titre)
                ->text($contact->description);
            try {
                $mailer->send($mail);
    
                //Message affiché une seule fois, sur la page suivante
                $this->addFlash('success', 'Votre demande a bien été envoyée. Nous vous répondrons par mail.');
    
                // Redirection : actualiser la page ne renvoie pas la demande
                return $this->redirectToRoute('app_contact');
            } catch (TransportExceptionInterface $e) {
                // Panne du serveur mail : journalisée sans les données du visiteur
                $logErreur->error('Contact : échec de l\'envoi du mail.', ['erreur' => $e->getMessage()]);

                // Erreur affichée sur le formulaire, qui reste rempli
                $formulaire->addError(new FormError('Votre demande n\'a pas pu être envoyée. Réessayez plus tard.'));
            }
        }


        return $this->render('contact/contact.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
