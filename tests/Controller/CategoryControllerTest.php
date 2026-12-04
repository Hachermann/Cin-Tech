<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Tests\AppWebTestCase;

/**
 * CRUD des catégories (test généré par make:crud, adapté aux libellés français du projet).
 * Depuis la Séance 4 - TP 2, ces pages sont réservées à ROLE_ADMIN.
 */
final class CategoryControllerTest extends AppWebTestCase
{
    private CategoryRepository $categoryRepository;
    private string $path = '/category/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->categoryRepository = $this->em->getRepository(Category::class);
        $this->client->loginUser($this->createUser('admin@test.fr', ['ROLE_ADMIN']));
    }

    public function testSimpleUserGets403(): void
    {
        $this->client->loginUser($this->createUser('user@test.fr', ['ROLE_USER']));
        $this->client->request('GET', '/category');

        self::assertResponseStatusCodeSame(403);
    }

    private function createCategory(string $name): Category
    {
        $category = (new Category())->setName($name);
        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    public function testIndex(): void
    {
        $this->client->followRedirects();
        $this->client->request('GET', $this->path);

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('Catégories');
    }

    public function testNew(): void
    {
        $this->client->request('GET', sprintf('%snew', $this->path));
        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Créer', [
            'category[name]' => 'Testing',
        ]);

        self::assertResponseRedirects('/category');
        self::assertSame(1, $this->categoryRepository->count([]));
    }

    public function testShow(): void
    {
        $fixture = $this->createCategory('My Title');

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('My Title');
    }

    public function testEdit(): void
    {
        $fixture = $this->createCategory('Value');

        $this->client->request('GET', sprintf('%s%s/edit', $this->path, $fixture->getId()));
        $this->client->submitForm('Mettre à jour', [
            'category[name]' => 'Something New',
        ]);

        self::assertResponseRedirects('/category');

        $this->em->clear();
        self::assertSame('Something New', $this->categoryRepository->find($fixture->getId())->getName());
    }

    public function testRemove(): void
    {
        $fixture = $this->createCategory('Value');

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));
        $this->client->submitForm('Supprimer');

        self::assertResponseRedirects('/category');
        self::assertSame(0, $this->categoryRepository->count([]));
    }
}
