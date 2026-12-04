<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AppHomeController extends AbstractController
{
    // Page générée par make:controller : déplacée sur /app/home car elle avait la même route
    // et le même nom que la vraie page d'accueil (HomeController) et n'était donc jamais affichée.
    #[Route('/app/home', name: 'app_app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('app_home/index.html.twig', [
            'controller_name' => 'AppHomeController',
        ]);
    }
}
