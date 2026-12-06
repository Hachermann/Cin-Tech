<?php

namespace App\Tests;

use App\Entity\Category;
use App\Entity\Favorite;
use App\Entity\Movie;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base des tests fonctionnels : la base _test est vidée avant chaque test
 * (dans l'ordre des clés étrangères) et quelques fabriques créent les données utiles.
 */
abstract class AppWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $connection = $this->em->getConnection();
        foreach (['favorite', 'review', 'movie', 'category', '`user`'] as $table) {
            $connection->executeStatement('DELETE FROM ' . $table);
        }
    }

    protected function createUser(string $email, array $roles = []): User
    {
        // Mot de passe factice : ces tests se connectent avec loginUser(), pas avec le formulaire
        $user = (new User())->setEmail($email)->setRoles($roles)->setPassword('not-used');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createMovie(string $title = 'Inception', int $duree = 148): Movie
    {
        $category = (new Category())->setName('Science-Fiction');
        $movie = (new Movie())
            ->setTitle($title)
            ->setSynopsis('Synopsis de test')
            ->setDuree($duree)
            ->setDateSortie(new \DateTime('2010-07-21'))
            ->setCategory($category);

        $this->em->persist($category);
        $this->em->persist($movie);
        $this->em->flush();

        return $movie;
    }

    protected function createFavorite(User $owner, Movie $movie, string $status = Favorite::STATUS_TO_WATCH, ?string $note = null): Favorite
    {
        $favorite = (new Favorite())->setOwner($owner)->setMovie($movie)->setStatus($status)->setNote($note);
        $this->em->persist($favorite);
        $this->em->flush();

        return $favorite;
    }
}
