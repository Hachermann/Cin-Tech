<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Favorite;

/**
 * Logique métier des favoris (Lot v1.1.0 - ticket #10) :
 * - taux de complétion : part des favoris marqués « déjà vu » ;
 * - temps restant : durée cumulée des films encore « à voir ».
 */
final class FavoriteStatsService
{
    /**
     * @param Favorite[] $favorites
     *
     * @return array{total: int, watched: int, completionRate: float, remainingMinutes: int, remainingLabel: string}
     */
    public function summarize(array $favorites): array
    {
        $remaining = $this->remainingMinutes($favorites);

        return [
            'total' => count($favorites),
            'watched' => count(array_filter($favorites, static fn (Favorite $f): bool => $f->isWatched())),
            'completionRate' => $this->completionRate($favorites),
            'remainingMinutes' => $remaining,
            'remainingLabel' => $this->formatDuration($remaining),
        ];
    }

    /**
     * Pourcentage de favoris déjà vus, arrondi à 1 décimale (0.0 pour une liste vide).
     *
     * @param Favorite[] $favorites
     */
    public function completionRate(array $favorites): float
    {
        if ($favorites === []) {
            return 0.0;
        }

        $watched = count(array_filter($favorites, static fn (Favorite $f): bool => $f->isWatched()));

        return round($watched / count($favorites) * 100, 1);
    }

    /**
     * Minutes de film restant à voir (les films déjà vus ne comptent pas).
     *
     * @param Favorite[] $favorites
     */
    public function remainingMinutes(array $favorites): int
    {
        $total = 0;

        foreach ($favorites as $favorite) {
            if (!$favorite->isWatched()) {
                $total += max(0, (int) $favorite->getMovie()?->getDuree());
            }
        }

        return $total;
    }

    /**
     * 45 => « 45 min », 120 => « 2 h », 317 => « 5 h 17 ».
     */
    public function formatDuration(int $minutes): string
    {
        $minutes = max(0, $minutes);

        if ($minutes < 60) {
            return $minutes . ' min';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $rest === 0 ? $hours . ' h' : sprintf('%d h %02d', $hours, $rest);
    }
}
