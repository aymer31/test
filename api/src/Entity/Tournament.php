<?php

namespace App\Entity;

use App\Enum\TournamentAccess;
use App\Enum\TournamentStatus;
use App\Repository\TournamentRepository;
use App\Search\SearchText;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: TournamentRepository::class)]
#[ORM\Index(name: 'tournament_status_starts_at', columns: ['status', 'starts_at'])]
class Tournament
{
    #[ORM\Id, ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'text')]
    public string $presentation = '';

    #[ORM\Column(type: 'text')]
    public string $rules = '';

    #[ORM\Column]
    public bool $deckListRequired = false;

    #[ORM\Column(length: 20)]
    public TournamentStatus $status = TournamentStatus::Draft;

    /** Nom, jeu, thème et plateforme, simplifiés par SearchText pour la recherche. */
    #[ORM\Column(type: 'text')]
    private string $searchText;

    /**
     * Le thème et la plateforme sont copiés en texte : l'organisateur peut saisir
     * une valeur libre, et une archive garde le libellé d'origine.
     * Le slug n'est rempli que si la valeur vient du catalogue ; il sert au filtre.
     */
    public function __construct(
        #[ORM\Column(length: 80)]
        private string $name,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Game $game,
        #[ORM\Column(length: 80)]
        private string $themeName,
        #[ORM\Column(length: 80)]
        private string $platformName,
        #[ORM\Column(length: 50, nullable: true)]
        private ?string $platformSlug,
        #[ORM\Column(type: 'datetimetz_immutable')]
        private \DateTimeImmutable $startsAt,
        #[ORM\Column]
        private int $maxPlayers,
        #[ORM\Column(length: 20)]
        private TournamentAccess $access,
    ) {
        $this->id = Uuid::v7();
        $this->searchText = SearchText::normalize("$name {$game->name} $themeName $platformName");
    }

    public function isPublic(): bool
    {
        return TournamentStatus::Draft !== $this->status;
    }

    /** @return array<string, mixed> Forme « TournamentSummary » de l'API. */
    public function toSummary(): array
    {
        return [
            'id' => $this->id->toRfc4122(),
            'name' => $this->name,
            'game' => ['slug' => $this->game->getSlug(), 'name' => $this->game->name],
            'theme' => $this->themeName,
            'platform' => $this->platformName,
            'startsAt' => $this->startsAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            'maxPlayers' => $this->maxPlayers,
            'access' => $this->access->value,
            'status' => $this->status->value,
        ];
    }

    /** @return array<string, mixed> Forme « Tournament » de l'API. */
    public function toDetail(): array
    {
        return $this->toSummary() + [
            'presentation' => $this->presentation,
            'rules' => $this->rules,
            'deckListRequired' => $this->deckListRequired,
        ];
    }
}
