<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\LegacyBoxOfficeService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests de non-régression du module Legacy (tickets #03 et #12).
 *
 * Chaque règle du cahier des charges est verrouillée par au moins un cas,
 * avec les valeurs limites (17/18 ans, 64/65 ans, notes nulles, arrondis) :
 * si une seule règle de LegacyBoxOfficeService est cassée, la suite passe au rouge.
 */
final class LegacyBoxOfficeServiceTest extends TestCase
{
    private LegacyBoxOfficeService $service;

    protected function setUp(): void
    {
        $this->service = new LegacyBoxOfficeService();
    }

    // ---------------------------------------------------------------
    // formatBadge()
    // ---------------------------------------------------------------

    public static function badgeProvider(): iterable
    {
        yield 'tag renseigné mis en majuscules' => [['title' => 'Inception', 'tag' => 'imax'], '[IMAX] Inception'];
        yield 'tag déjà en majuscules' => [['title' => 'Parasite', 'tag' => 'VO'], '[VO] Parasite'];
        yield 'tag null => STANDARD' => [['title' => "Anatomie d'une chute", 'tag' => null], "[STANDARD] Anatomie d'une chute"];
        yield 'tag absent => STANDARD' => [['title' => 'Dune'], '[STANDARD] Dune'];
        yield 'tag vide => STANDARD' => [['title' => 'Dune', 'tag' => ''], '[STANDARD] Dune'];
        yield 'tag composé d\'espaces => STANDARD' => [['title' => 'Dune', 'tag' => '   '], '[STANDARD] Dune'];
        yield 'titre absent => chaîne vide' => [['tag' => '3d'], '[3D] '];
    }

    #[DataProvider('badgeProvider')]
    public function testFormatBadge(array $entry, string $expected): void
    {
        self::assertSame($expected, $this->service->formatBadge($entry));
    }

    // ---------------------------------------------------------------
    // calculateAverageRating() — ticket #03 « Moyenne des notes fausse »
    // ---------------------------------------------------------------

    public static function averageProvider(): iterable
    {
        yield 'ticket #03 : 5 et 2 => 3.5 (et non 3)' => [[5, 2], 3.5];
        yield 'les notes null sont ignorées' => [[5, null, 4], 4.5];
        yield 'liste vide => 0.0' => [[], 0.0];
        yield 'uniquement des null => 0.0' => [[null, null], 0.0];
        yield 'arrondi à 1 décimale (4.666… => 4.7)' => [[5, 4, 5], 4.7];
        yield 'arrondi à 1 décimale (4.333… => 4.3)' => [[4, 4, 5], 4.3];
        yield 'une note de 0 compte dans la moyenne' => [[0, 4], 2.0];
        yield 'notes décimales' => [[2.5, 3.5], 3.0];
    }

    #[DataProvider('averageProvider')]
    public function testCalculateAverageRating(array $ratings, float $expected): void
    {
        self::assertSame($expected, $this->service->calculateAverageRating($ratings));
    }

    // ---------------------------------------------------------------
    // calculateTicketPrice()
    // ---------------------------------------------------------------

    public static function priceProvider(): iterable
    {
        // [prix de base, âge, abonné, prix attendu]
        yield 'adulte plein tarif' => [12.0, 30, false, 12.0];
        yield 'mineur 17 ans : -25 %' => [12.0, 17, false, 9.0];
        yield '18 ans : plein tarif (borne)' => [12.0, 18, false, 12.0];
        yield '64 ans : plein tarif (borne)' => [12.0, 64, false, 12.0];
        yield 'senior 65 ans inclus : -25 %' => [12.0, 65, false, 9.0];
        yield 'senior 80 ans : -25 %' => [12.0, 80, false, 9.0];
        yield 'abonné adulte : -20 %' => [12.0, 30, true, 9.6];
        yield 'abonné mineur : remises cumulées' => [12.0, 16, true, 7.2];
        yield 'abonné senior : remises cumulées' => [12.0, 70, true, 7.2];
        yield 'arrondi au centime' => [9.99, 30, true, 7.99];
        yield 'enfant 10 ans, base 10 €' => [10.0, 10, false, 7.5];
    }

    #[DataProvider('priceProvider')]
    public function testCalculateTicketPrice(float $basePrice, int $age, bool $isMember, float $expected): void
    {
        self::assertSame($expected, $this->service->calculateTicketPrice($basePrice, $age, $isMember));
    }
}
