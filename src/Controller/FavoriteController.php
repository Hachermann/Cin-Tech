<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\User;
use App\Entity\Favorite;
use App\Form\FavoriteType;
use App\Repository\FavoriteRepository;
use App\Security\Voter\FavoriteVoter;
use App\Service\FavoriteStatsService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Un visiteur non connecté est redirigé vers la page de connexion
#[IsGranted('ROLE_USER')]
final class FavoriteController extends AbstractController
{
    #[Route('/favoris', name: 'app_favorite_index', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, FavoriteRepository $favoriteRepository, FavoriteStatsService $stats): Response
    {
        // QueryBuilder : favoris + films + catégories en une seule requête (pas de N+1)
        $favorites = $favoriteRepository->findForOwner($user);

        return $this->render('favorite/index.html.twig', [
            'favorites' => $favorites,
            'stats' => $stats->summarize($favorites),
        ]);
    }

    /**
     * Modification d'un favori (statut, note). Le Voter renvoie une 403 si ce n'est pas le sien.
     */
    #[Route('/favoris/{id}/modifier', name: 'app_favorite_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(FavoriteVoter::EDIT, subject: 'favorite')]
    public function edit(Favorite $favorite, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FavoriteType::class, $favorite);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Favori mis à jour.');

            return $this->redirectToRoute('app_favorite_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('favorite/edit.html.twig', [
            'favorite' => $favorite,
            'movie' => $favorite->getMovie(),
            'form' => $form,
        ]);
    }

    #[Route('/favoris/{id}', name: 'app_favorite_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(Movie $movie, Request $request, #[CurrentUser] User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('favorite' . $movie->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($user->getFavorites()->contains($movie)) {
            $user->removeFavorite($movie);
            $this->addFlash('warning', 'Film retiré des favoris.');
        } else {
            $user->addFavorite($movie);
            $this->addFlash('success', 'Film ajouté aux favoris.');
        }
        $em->flush();

        // Retour à la page d'où vient le clic
        return $this->redirect(
            $request->headers->get('referer') ?? $this->generateUrl('app_favorite_index'),
            Response::HTTP_SEE_OTHER
        );
    }
}
