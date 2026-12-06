<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Favorite;
use App\Entity\Movie;
use App\Service\FavoriteStatsService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Test unitaire de la logique métier des favoris (sans base de données).
 */
final class FavoriteStatsServiceTest extends TestCase
{
    private FavoriteStatsService $service;

    protected function setUp(): void
    {
        $this->service = new FavoriteStatsService();
    }

    private function favorite(int $duree, string $status): Favorite
    {
        return (new Favorite())
            ->setMovie((new Movie())->setTitle('Film')->setDuree($duree))
            ->setStatus($status);
    }

    public function testSummaryOfAMixedList(): void
    {
        $summary = $this->service->summarize([
            $this->favorite(148, Favorite::STATUS_TO_WATCH),
            $this->favorite(169, Favorite::STATUS_TO_WATCH),
            $this->favorite(107, Favorite::STATUS_WATCHED),
        ]);

        self::assertSame(3, $summary['total']);
        self::assertSame(1, $summary['watched']);
        self::assertSame(33.3, $summary['completionRate']);
        // Seuls les films « à voir » comptent : 148 + 169 = 317 min
        self::assertSame(317, $summary['remainingMinutes']);
        self::assertSame('5 h 17', $summary['remainingLabel']);
    }

    public function testEmptyListDoesNotDivideByZero(): void
    {
        $summary = $this->service->summarize([]);

        self::assertSame(0.0, $summary['completionRate']);
        self::assertSame(0, $summary['remainingMinutes']);
        self::assertSame('0 min', $summary['remainingLabel']);
    }

    public function testCompletionRateIsRoundedToOneDecimal(): void
    {
        self::assertSame(66.7, $this->service->completionRate([
            $this->favorite(100, Favorite::STATUS_WATCHED),
            $this->favorite(100, Favorite::STATUS_WATCHED),
            $this->favorite(100, Favorite::STATUS_TO_WATCH),
        ]));
    }

    public static function durationProvider(): iterable
    {
        yield 'moins d\'une heure' => [45, '45 min'];
        yield 'heure pile' => [120, '2 h'];
        yield 'minutes sur deux chiffres' => [427, '7 h 07'];
        yield 'négatif ramené à zéro' => [-10, '0 min'];
    }

    #[DataProvider('durationProvider')]
    public function testFormatDuration(int $minutes, string $expected): void
    {
        self::assertSame($expected, $this->service->formatDuration($minutes));
    }
}
