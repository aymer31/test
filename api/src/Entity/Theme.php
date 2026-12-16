<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'theme_game_slug', columns: ['game_id', 'slug'])]
class Theme
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'themes')]
        #[ORM\JoinColumn(nullable: false)]
        private Game $game,
        #[ORM\Column(length: 50)]
        private string $slug,
        #[ORM\Column(length: 80)]
        public string $name,
    ) {
        $game->getThemes()->add($this);
    }

    public function getSlug(): string
    {
        return $this->slug;
    }
}
