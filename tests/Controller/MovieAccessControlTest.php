<?php

namespace App\Tests\Controller;

use App\Entity\Movie;
use App\Tests\AppWebTestCase;

/**
 * Séance 4 - TP 2 : verrouillage ROLE_ADMIN de l'administration des films.
 */
final class MovieAccessControlTest extends AppWebTestCase
{
    public function testSimpleUserGets403OnMovieCreation(): void
    {
        $this->client->loginUser($this->createUser('user@test.fr', ['ROLE_USER']));
        $this->client->request('GET', '/catalogue/nouveau');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanOpenMovieCreation(): void
    {
        $this->client->loginUser($this->createUser('admin@test.fr', ['ROLE_ADMIN']));
        $this->client->request('GET', '/catalogue/nouveau');

        self::assertResponseIsSuccessful();
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/catalogue/nouveau');

        self::assertResponseRedirects('/login');
    }

    public function testSimpleUserCannotEditOrDeleteAMovie(): void
    {
        $movie = $this->createMovie('Dune');
        $this->client->loginUser($this->createUser('user@test.fr'));

        $this->client->request('GET', sprintf('/catalogue/%d/modifier', $movie->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', sprintf('/catalogue/%d/supprimer', $movie->getId()), ['_token' => 'peu-importe']);
        self::assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertNotNull($this->em->getRepository(Movie::class)->find($movie->getId()));
    }

    public function testDeleteUrlTypedInTheBrowserReturns405(): void
    {
        $movie = $this->createMovie('Dune');
        $this->client->loginUser($this->createUser('admin@test.fr', ['ROLE_ADMIN']));

        $this->client->request('GET', sprintf('/catalogue/%d/supprimer', $movie->getId()));

        self::assertResponseStatusCodeSame(405);
    }

    public function testAdminButtonsAreHiddenFromSimpleUsers(): void
    {
        $movie = $this->createMovie('Dune');
        $editLink = sprintf('a[href="/catalogue/%d/modifier"]', $movie->getId());

        $this->client->loginUser($this->createUser('user@test.fr'));
        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        self::assertSelectorNotExists($editLink);
        self::assertSelectorNotExists('a[href="/catalogue/nouveau"]');

        $this->client->loginUser($this->createUser('admin@test.fr', ['ROLE_ADMIN']));
        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        self::assertSelectorExists($editLink);
        self::assertSelectorExists('a[href="/catalogue/nouveau"]');
    }
}
