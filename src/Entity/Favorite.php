<?php

namespace App\Entity;

use App\Repository\FavoriteRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lot v1.1.0 - Ticket #10 : un film mis en favori par un utilisateur.
 *
 * Entité dédiée (plutôt qu'une simple table ManyToMany) : elle porte la date d'ajout,
 * un statut « à voir / déjà vu » et une note personnelle modifiables par le propriétaire.
 */
#[ORM\Entity(repositoryClass: FavoriteRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_FAVORITE_OWNER_MOVIE', columns: ['owner_id', 'movie_id'])]
#[UniqueEntity(fields: ['owner', 'movie'], message: 'Ce film est déjà dans vos favoris.')]
class Favorite
{
    public const STATUS_TO_WATCH = 'a_voir';
    public const STATUS_WATCHED = 'vu';

    /** Libellés affichés => valeurs stockées (utilisé par le formulaire) */
    public const STATUSES = [
        'À voir' => self::STATUS_TO_WATCH,
        'Déjà vu' => self::STATUS_WATCHED,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'favoriteEntries')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?User $owner = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Movie $movie = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire.')]
    #[Assert\Choice(choices: [self::STATUS_TO_WATCH, self::STATUS_WATCHED], message: 'Statut inconnu.')]
    private string $status = self::STATUS_TO_WATCH;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'La note ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $note = null;

    #[ORM\Column]
    private \DateTimeImmutable $addedAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $watchedAt = null;

    public function __construct()
    {
        $this->addedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function getMovie(): ?Movie
    {
        return $this->movie;
    }

    public function setMovie(?Movie $movie): static
    {
        $this->movie = $movie;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Règle métier : la date de visionnage suit automatiquement le statut.
     * Passer à « déjà vu » horodate le film, revenir à « à voir » efface la date.
     */
    public function setStatus(?string $status): static
    {
        $status ??= '';

        if ($status === self::STATUS_WATCHED && $this->status !== self::STATUS_WATCHED) {
            $this->watchedAt = new \DateTimeImmutable();
        } elseif ($status !== self::STATUS_WATCHED) {
            $this->watchedAt = null;
        }

        $this->status = $status;

        return $this;
    }

    public function isWatched(): bool
    {
        return $this->status === self::STATUS_WATCHED;
    }

    public function getStatusLabel(): string
    {
        return array_search($this->status, self::STATUSES, true) ?: $this->status;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getAddedAt(): \DateTimeImmutable
    {
        return $this->addedAt;
    }

    public function getWatchedAt(): ?\DateTimeImmutable
    {
        return $this->watchedAt;
    }
}
