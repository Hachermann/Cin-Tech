# CinéTech

Catalogue de films développé avec Symfony.

## Installation

```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load -n
symfony serve
```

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
- `/catalogue` : catalogue des films
