<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Platform;
use App\Entity\Theme;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class GameController
{
    #[Route('/games', methods: ['GET'])]
    public function list(EntityManagerInterface $em): JsonResponse
    {
        $option = fn (Theme|Platform $o) => ['slug' => $o->getSlug(), 'name' => $o->name];

        return new JsonResponse([
            'items' => array_map(fn (Game $game) => [
                'slug' => $game->getSlug(),
                'name' => $game->name,
                'themes' => $game->getThemes()->map($option)->getValues(),
                'platforms' => $game->getPlatforms()->map($option)->getValues(),
            ], $em->getRepository(Game::class)->findBy([], ['name' => 'ASC'])),
        ]);
    }
}
