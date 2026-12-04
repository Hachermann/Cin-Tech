<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Favorite;
use App\Entity\Movie;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * Règles métier portées par les entités : date de visionnage automatique et pas de doublon.
 */
final class FavoriteTest extends TestCase
{
    public function testWatchedDateFollowsTheStatus(): void
    {
        $favorite = new Favorite();
        self::assertSame(Favorite::STATUS_TO_WATCH, $favorite->getStatus());
        self::assertNull($favorite->getWatchedAt());

        $favorite->setStatus(Favorite::STATUS_WATCHED);
        self::assertNotNull($favorite->getWatchedAt());

        $favorite->setStatus(Favorite::STATUS_TO_WATCH);
        self::assertNull($favorite->getWatchedAt());
    }

    public function testUserCannotFavoriteTheSameMovieTwice(): void
    {
        $user = new User();
        $movie = (new Movie())->setTitle('Dune');

        $user->addFavorite($movie)->addFavorite($movie);
        self::assertCount(1, $user->getFavorites());
        self::assertTrue($user->hasFavorite($movie));

        $user->removeFavorite($movie);
        self::assertCount(0, $user->getFavorites());
    }
}
