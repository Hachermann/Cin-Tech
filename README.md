# CinéTech

Catalogue de films développé avec Symfony.

## Installation

Prérequis : PHP 8.4 ou plus, Composer, MySQL en local.

```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
symfony serve
```

Par défaut, l'application se connecte à MySQL en `root` sans mot de passe sur `127.0.0.1:3306`
(`DATABASE_URL` dans `.env`). Pour une autre configuration, mettez votre propre `DATABASE_URL`
dans un fichier `.env.local` (et dans `.env.test.local` pour les tests, car `.env.local` n'est pas lu en test).

## Comptes de test

Ces comptes sont créés par les fixtures (`src/DataFixtures/AppFixtures.php`).
Les mots de passe sont hachés en base avec `UserPasswordHasherInterface`.

| Rôle         | Email               | Mot de passe |
|--------------|---------------------|--------------|
| `ROLE_ADMIN` | `admin@cinetech.fr` | `admin123`   |
| `ROLE_USER`  | `user@cinetech.fr`  | `user123`    |

> ⚠️ `doctrine:fixtures:load -n` vide la base avant de la remplir : les comptes créés via `/register` sont supprimés.

## Pages utiles

- `/login` : connexion (redirige vers le catalogue)
- `/register` : inscription
- `/logout` : déconnexion
- `/catalogue` : catalogue des films (bouton « Ajouter aux favoris » une fois connecté)
- `/favoris` : mes favoris, avec progression et temps restant à voir (connexion requise)
- `/favoris/{id}/modifier` : statut « À voir / Déjà vu » et note personnelle d'un favori
- `/catalogue/{id}` : fiche film et avis des membres (publication réservée aux comptes connectés)
- `/catalogue/nouveau`, `/catalogue/{id}/modifier`, `/category` : administration, réservée à `ROLE_ADMIN` (403 sinon)

## Lancer les tests

Les tests utilisent une base séparée, `cinetech_test` : Doctrine ajoute automatiquement le suffixe `_test`
en environnement de test. Les tests vident cette base à chaque lancement ; la base `cinetech` n'est jamais touchée.

À faire une seule fois (puis relancer la migration après chaque nouvelle migration) :

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate -n --env=test
```

Puis :

```bash
php bin/phpunit
```

Résultat attendu : `OK (62 tests, 135 assertions)`.
