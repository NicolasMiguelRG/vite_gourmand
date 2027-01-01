<?php

namespace App\Service;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Jeton;
use App\Repository\JetonRepository;

/**
 * Crée et vérifie les liens personnels envoyés par mail.
 */
final class GestionJetons
{
    /**
     * @param EntityManagerInterface $entityManager L'enregistrement en base
     * @param JetonRepository $jetonRepository La lecture de la table des jetons
     */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly JetonRepository $jetonRepository,
    ) {}

    /**
     * Crée un lien personnel pour un compte et renvoie son code.
     *
     * @param Utilisateur $utilisateur Le compte concerné
     * @param string $type L'usage du lien (confirmation, réinitialisation ou changement_email)
     * @param string $duree La durée de validité, par exemple « +24 hours »
     * @param string|null $nouvelEmail La nouvelle adresse mail à confirmer, s'il y en a une
     *
     * @return string Le code à mettre dans le lien, jamais enregistré en clair
     */
    public function creer(
        Utilisateur $utilisateur,
        string $type,
        string $duree,
        ?string $nouvelEmail = null,
    ): string {

        // Un seul lien valable à la fois : les anciens expirent maintenant
        $this->annuler($utilisateur, $type);

        // 32 octets au hasard, écrits en 64 caractères lisibles
        $code = bin2hex(random_bytes(32));
        // Empreinte : toujours la même pour un même code
        $empreinte = hash('sha256', $code);

        // Seule l'empreinte est enregistrée : le vrai code n'existe que dans le mail
        $jeton = new Jeton();
        $jeton->setCode($empreinte);
        $jeton->setType($type);
        $jeton->setDateExpiration(new \DateTimeImmutable($duree));
        $jeton->setUtilisateur($utilisateur);
        $jeton->setNouvelEmail($nouvelEmail);

        $this->entityManager->persist($jeton);
        $this->entityManager->flush();

        return $code;
    }

    /**
     * Annule les liens d'un compte qui n'ont pas encore servi. L'enregistrement est fait par la méthode qui l'appelle.
     *
     * @param Utilisateur $utilisateur Le compte concerné
     * @param string $type L'usage des liens à annuler
     */
    public function annuler(Utilisateur $utilisateur, string $type): void
    {
        $jetons = $this->jetonRepository->findBy([
            'utilisateur' => $utilisateur,
            'type' => $type,
            'dateUtilisation' => null,
        ]);

        foreach ($jetons as $jeton) {
            $jeton->setDateExpiration(new \DateTimeImmutable());
        }
    }

    /**
     * Cherche un jeton encore valable à partir de son code.
     *
     * @param string $code Le code contenu dans le lien
     * @param string $type L'usage du lien (confirmation, réinitialisation ou changement_email)
     *
     * @return Jeton|null Le jeton, ou null s'il est inconnu, déjà utilisé ou expiré
     */
    public function trouver(string $code, string $type): ?Jeton
    {
        $jeton = $this->jetonRepository->findOneBy(['code' => hash('sha256', $code), 'type' => $type]);

        // Jeton inconnu
        if ($jeton === null) {
            return null;
        }

        // Jeton déjà utilisé
        if ($jeton->getDateUtilisation()) {
            return null;
        }

        // Jeton périmé
        if ($jeton->getDateExpiration() < new \DateTimeImmutable()) {
            return null;
        }

        return $jeton;
    }
}
