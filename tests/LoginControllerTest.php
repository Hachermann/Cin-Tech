<?php

namespace App\Tests;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Connexion (test généré par make:security:form-login, adapté au formulaire en français).
 */
class LoginControllerTest extends AppWebTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        /** @var UserPasswordHasherInterface $passwordHasher */
        $passwordHasher = static::getContainer()->get('security.user_password_hasher');

        $user = (new User())->setEmail('email@example.com');
        $user->setPassword($passwordHasher->hashPassword($user, 'password'));

        $this->em->persist($user);
        $this->em->flush();
    }

    public function testLogin(): void
    {
        // Refusé : email inconnu
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Se connecter', [
            '_username' => 'doesNotExist@example.com',
            '_password' => 'password',
        ]);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();

        // On ne révèle pas si le compte existe
        self::assertSelectorTextContains('body', 'Invalid credentials.');

        // Refusé : mauvais mot de passe
        $this->client->submitForm('Se connecter', [
            '_username' => 'email@example.com',
            '_password' => 'bad-password',
        ]);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Invalid credentials.');

        // Succès : redirection vers le catalogue (default_target_path)
        $this->client->submitForm('Se connecter', [
            '_username' => 'email@example.com',
            '_password' => 'password',
        ]);

        self::assertResponseRedirects('/catalogue');
        $this->client->followRedirect();
        self::assertSelectorTextNotContains('body', 'Invalid credentials.');
        self::assertSelectorTextContains('header', 'email@example.com');
    }
}
