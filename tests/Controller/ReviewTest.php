<?php

namespace App\Tests\Controller;

use App\Entity\Review;
use App\Tests\AppWebTestCase;

/**
 * Séance 4 - TP 2 : avis rattachés au compte connecté.
 */
final class ReviewTest extends AppWebTestCase
{
    public function testConnectedUserPublishesAReviewLinkedServerSide(): void
    {
        $movie = $this->createMovie('Parasite');
        $user = $this->createUser('user@test.fr');
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        $this->client->submitForm('Publier mon avis', [
            'review[rating]' => 4,
            'review[comment]' => 'Drôle, grinçant et très bien filmé.',
        ]);

        self::assertResponseRedirects(sprintf('/catalogue/%d', $movie->getId()));
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-test="review"]', 'Drôle, grinçant et très bien filmé.');

        $this->em->clear();
        $review = $this->em->getRepository(Review::class)->findOneBy([]);
        self::assertSame($user->getId(), $review->getAuthor()->getId());
        self::assertSame($movie->getId(), $review->getMovie()->getId());
    }

    public function testAnonymousCannotPublishAReview(): void
    {
        $movie = $this->createMovie('Parasite');

        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('form[name="review"]');

        // Un POST forgé à la main est refusé
        $this->client->request('POST', sprintf('/catalogue/%d', $movie->getId()), [
            'review' => ['rating' => 5, 'comment' => 'Avis anonyme forgé'],
        ]);

        self::assertResponseRedirects('/login');
        self::assertSame(0, $this->em->getRepository(Review::class)->count([]));
    }

    public function testInvalidReviewIsRejected(): void
    {
        $movie = $this->createMovie('Parasite');
        $this->client->loginUser($this->createUser('user@test.fr'));

        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        $this->client->submitForm('Publier mon avis', ['review[comment]' => 'ok']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(Review::class)->count([]));
    }

    public function testScriptInCommentIsDisplayedAsText(): void
    {
        $movie = $this->createMovie('Parasite');
        $this->em->persist((new Review())
            ->setMovie($movie)
            ->setAuthor($this->createUser('pirate@test.fr'))
            ->setRating(1)
            ->setComment("<script>alert('XSS')</script>")
            ->setCreatedAt(new \DateTimeImmutable()));
        $this->em->flush();

        $this->client->request('GET', sprintf('/catalogue/%d', $movie->getId()));
        $html = (string) $this->client->getResponse()->getContent();

        self::assertStringContainsString('&lt;script&gt;alert(&#039;XSS&#039;)&lt;/script&gt;', $html);
        self::assertStringNotContainsString("<script>alert('XSS')</script>", $html);
    }
}
