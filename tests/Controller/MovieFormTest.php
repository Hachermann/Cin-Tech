<?php

namespace App\Tests\Controller;

use App\Tests\AppWebTestCase;

/**
 * Formulaire d'ajout de film : la liste des catégories affiche leur nom, pas leur id.
 */
final class MovieFormTest extends AppWebTestCase
{
    public function testCategoryListShowsCategoryNames(): void
    {
        $category = $this->createMovie()->getCategory();
        $this->client->loginUser($this->createUser('admin@test.fr', ['ROLE_ADMIN']));

        $crawler = $this->client->request('GET', '/catalogue/nouveau');

        self::assertResponseIsSuccessful();
        $option = $crawler->filter(sprintf('select[name="catalogue_film[category]"] option[value="%d"]', $category->getId()));
        self::assertCount(1, $option);
        self::assertSame('Science-Fiction', trim($option->text()));
    }
}
