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
     * Affiche la liste des menus, filtrée selon les paramètres de l'URL.
     * 
     * Renvoie la page complète, ou selement les cartes des menus si la requête est en AJAX (filtrage sans rechargement).
     * 
     * Un paramètre vide ou invalide vaut null (FILTER_NULL_ON_FAILURE) au lieu de proivoquer une erreur 404.
     * 
     * @param int|null $theme               Identifiant du thème
     * @param int|null $regime              Identifiant du régime
     * @param int|null $personnes           Nombre de personnes
     * @param int|null $prixMaximum         Prix maximum
     * @param int|null $fourchetteMin       Borne basse de la fourchette de prix
     * @param int|null $fourchetteMax       Borne hausse de la fourchette de prix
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
    ): Response
    {
        $menus = $menuRepository->filtrerMenus($theme, 
        $regime, 
        $personnes, 
        $prixMaximum,
        $fourchetteMin,
        $fourchetteMax);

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
