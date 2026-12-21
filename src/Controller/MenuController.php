<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\MenuRepository;

final class MenuController extends AbstractController
{
    #[Route('/menus', name: 'app_menus')]
    public function liste(MenuRepository $menuRepository): Response
    {
        $menus = $menuRepository->findBy(['statut' => 'publié'], ['id' => 'ASC']);

        return $this->render('menu/liste.html.twig', [
            'menus' => $menus,
        ]);
    }
}
