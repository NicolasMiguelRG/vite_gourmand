<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\MenuRepository;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use App\Repository\ThemeRepository;
use App\Repository\RegimeRepository;
use Symfony\Component\HttpFoundation\Request;

/**
 * Gère l'affichage et le fitlrage des menus.
 */
final class MenuController extends AbstractController
{
    /**
     * Affiche la page des menus, ou seulement les cartes pour une requête AJAX.
     *
     * Les filtres viennent de l'adresse ; une valeur invalide devient null et n'est pas appliquée.
     *
     * @param Request          $request          La requête, pour reconnaître l'AJAX
     * @param MenuRepository   $menuRepository   L'accès aux menus
     * @param ThemeRepository  $themeRepository  L'accès aux thèmes, pour la liste déroulante
     * @param RegimeRepository $regimeRepository L'accès aux régimes, pour la liste déroulante
     * @param int|null         $theme            L'identifiant du thème choisi
     * @param int|null         $regime           L'identifiant du régime choisi
     * @param int|null         $personnes        Le nombre de convives
     * @param int|null         $prixMaximum      Le budget maximum, en euros
     * @param int|null         $fourchetteMin    Le prix le plus bas de la fourchette, en euros
     * @param int|null         $fourchetteMax    Le prix le plus haut de la fourchette, en euros
     *
     * @return Response La page complète, ou le fragment HTML des cartes
     */
    #[Route('/menus', name: 'app_menus')]
    public function liste(
        Request $request,
        MenuRepository $menuRepository,
        ThemeRepository $themeRepository,
        RegimeRepository $regimeRepository,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $theme = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $regime = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $personnes = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $prixMaximum = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $fourchetteMin = null,
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $fourchetteMax = null
    ): Response {
        $menus = $menuRepository->filtrerMenus(
            $theme,
            $regime,
            $personnes,
            $prixMaximum,
            $fourchetteMin,
            $fourchetteMax
        );

        //Requête AJAX du filtre : on renvoie uniquement les cartes, sans le layout
        if ($request->isXmlHttpRequest()) {
            return $this->render('menu/_cartes.html.twig', [
                'menus' => $menus,
            ]);
        }

        $themes = $themeRepository->findAll();
        $regimes = $regimeRepository->findAll();
        $prix = $menuRepository->trouverPrixExtremes();

        return $this->render('menu/liste.html.twig', [
            'menus' => $menus,
            'themes' => $themes,
            'regimes' => $regimes,
            'prix' => $prix,
        ]);
    }
}
