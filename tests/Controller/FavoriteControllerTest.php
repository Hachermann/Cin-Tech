<?php

namespace App\Tests\Controller;

use App\Entity\Favorite;
use App\Tests\AppWebTestCase;

/**
 * Lot v1.1.0 - ticket #10 : routes des favoris (200, 302, 403, 405), CSRF et XSS.
 */
final class FavoriteControllerTest extends AppWebTestCase
{
    public function testListShowsMyFavoritesWithStats(): void
    {
        $user = $this->createUser('user@test.fr');
        $this->createFavorite($user, $this->createMovie('Interstellar', 169));
        $this->createFavorite($user, $this->createMovie('Whiplash', 107), Favorite::STATUS_WATCHED);

        $this->client->loginUser($user);
        $this->client->request('GET', '/favoris');

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorCount(2, '[data-test="favorite"]');
        self::assertSelectorTextContains('[data-test="completion-rate"]', '50');
        self::assertSelectorTextContains('[data-test="remaining-time"]', '2 h 49');
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/favoris');

        self::assertResponseRedirects('/login');
    }

    public function testAddingThenRemovingFromTheMoviePage(): void
    {
        $user = $this->createUser('user@test.fr');
        $movie = $this->createMovie('Dune');
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        $this->client->submitForm('☆ Ajouter aux favoris');
        self::assertResponseRedirects();
        self::assertSame(1, $this->em->getRepository(Favorite::class)->count([]));

        $this->client->followRedirect();
        $this->client->submitForm('★ Retirer des favoris');
        self::assertSame(0, $this->em->getRepository(Favorite::class)->count([]));
    }

    public function testToggleRefusesGetAndInvalidToken(): void
    {
        $movie = $this->createMovie();
        $this->client->loginUser($this->createUser('user@test.fr'));

        // Taper l'URL dans le navigateur ne fait rien
        $this->client->request('GET', sprintf('/favoris/%d', $movie->getId()));
        self::assertResponseStatusCodeSame(405);

        // POST sans jeton CSRF valide
        $this->client->request('POST', sprintf('/favoris/%d', $movie->getId()), ['_token' => 'faux']);
        self::assertResponseStatusCodeSame(403);

        self::assertSame(0, $this->em->getRepository(Favorite::class)->count([]));
    }

    public function testOwnerEditsStatusAndNote(): void
    {
        $user = $this->createUser('user@test.fr');
        $favorite = $this->createFavorite($user, $this->createMovie());
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/favoris/%d/modifier', $favorite->getId()));
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Enregistrer', [
            'favorite[status]' => Favorite::STATUS_WATCHED,
            'favorite[note]' => 'Vu au cinéma',
        ]);
        self::assertResponseRedirects('/favoris');

        $this->em->clear();
        $updated = $this->em->getRepository(Favorite::class)->find($favorite->getId());
        self::assertTrue($updated->isWatched());
        self::assertNotNull($updated->getWatchedAt());
        self::assertSame('Vu au cinéma', $updated->getNote());
    }

    public function testInvalidNoteIsRejected(): void
    {
        $user = $this->createUser('user@test.fr');
        $favorite = $this->createFavorite($user, $this->createMovie());
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/favoris/%d/modifier', $favorite->getId()));
        $this->client->submitForm('Enregistrer', ['favorite[note]' => str_repeat('a', 256)]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testIdorOnSomeoneElseFavoriteIs403(): void
    {
        $victim = $this->createUser('victime@test.fr');
        $favorite = $this->createFavorite($victim, $this->createMovie(), Favorite::STATUS_TO_WATCH, 'Note privée');

        $this->client->loginUser($this->createUser('attaquant@test.fr'));

        $this->client->request('GET', sprintf('/favoris/%d/modifier', $favorite->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', sprintf('/favoris/%d/modifier', $favorite->getId()), [
            'favorite' => ['status' => Favorite::STATUS_WATCHED, 'note' => 'piraté'],
        ]);
        self::assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertSame('Note privée', $this->em->getRepository(Favorite::class)->find($favorite->getId())->getNote());
    }

    public function testScriptInNoteIsDisplayedAsText(): void
    {
        $user = $this->createUser('user@test.fr');
        $this->createFavorite($user, $this->createMovie(), Favorite::STATUS_TO_WATCH, "<script>alert('XSS')</script>");
        $this->client->loginUser($user);

        $this->client->request('GET', '/favoris');
        $html = (string) $this->client->getResponse()->getContent();

        self::assertStringContainsString('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', $html);
        self::assertStringNotContainsString("<script>alert('XSS')</script>", $html);
    }
}
