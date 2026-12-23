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
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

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
     * @param MailerInterface $mailer Le service d'envoi des mails 
     * @param LoggerInterface $logErreur Le journal des erreurs
     * @param RateLimiterFactoryInterface $contactLimiter La limite d'envois par visiteur
     * 
     * @return Response La page de contact, ou une redirection après l'envoi
     */
    #[Route('/contact', name: 'app_contact')]
    public function contacter(Request $request, MailerInterface $mailer, LoggerInterface $logErreur, RateLimiterFactoryInterface $contactLimiter): Response
    {
        $contact = new DemandeContact();
        $formulaire = $this->createForm(ContactType::class, $contact);
        $formulaire->handleRequest($request);


        if ($formulaire->isSubmitted() && $formulaire->isValid()) {
            // Champ piège rempli : c'est un robot, on fait semblant d'avoir envoyé
            if ($formulaire->get('siteWeb')->getData() !== null) {
                $this->addFlash('success', 'Votre demande a bien été envoyée. Nous vous répondrons par mail.');

                return $this->redirectToRoute('app_contact');
            }

            $limite = $contactLimiter->create($request->getClientIp());

            if (!$limite->consume()->isAccepted()) {
                $formulaire->addError(new FormError('Erreur : Vous avez envoyé trop de demandes. Réessayez dans une heure.'));

                return $this->render('contact/contact.html.twig', [
                    'formulaire' => $formulaire,
                ]);
            }

            $mail = (new Email())
                ->to(self::MAIL_CONTACT)
                ->replyTo($contact->email)
                ->subject('Contact : ' . $contact->titre)
                ->text($contact->description);

            try {

                $mailer->send($mail);
                $this->addFlash('success', 'Votre demande a bien été envoyée. Nous vous répondrons par mail.'); 

                return $this->redirectToRoute('app_contact');

            } catch (TransportExceptionInterface $e) {

                $logErreur->error('Contact : échec de l\'envoi du mail.', ['erreur' => $e->getMessage()]);
                $formulaire->addError(new FormError('Erreur : Votre demande n\'a pas pu être envoyée. Réessayez plus tard.'));
            }
        }

        return $this->render('contact/contact.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
