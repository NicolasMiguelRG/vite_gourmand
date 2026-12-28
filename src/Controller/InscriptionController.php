<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Dto\DemandeInscription;
use App\Form\InscriptionType;

final class InscriptionController extends AbstractController
{
    #[Route('/inscription', name: 'app_inscription')]
    public function inscrire(Request $request ): Response
    {

        $inscription = new DemandeInscription();
        $formulaire = $this->createForm(InscriptionType::class, $inscription);
        $formulaire->handleRequest($request);

        return $this->render('inscription/inscription.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
