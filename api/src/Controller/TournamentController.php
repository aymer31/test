<?php

namespace App\Controller;

use App\Entity\Tournament;
use App\Http\ApiError;
use App\Repository\TournamentRepository;
use App\Search\TournamentSearch;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final readonly class TournamentController
{
    public function __construct(private TournamentRepository $tournaments)
    {
    }

    #[Route('/tournaments', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $search = TournamentSearch::fromRequest($request);
        ['items' => $items, 'total' => $total] = $this->tournaments->search($search);

        return new JsonResponse([
            'items' => array_map(fn (Tournament $t) => $t->toSummary(), $items),
            'total' => $total,
            'page' => $search->page,
            'pageCount' => max(1, (int) ceil($total / TournamentSearch::PAGE_SIZE)),
        ]);
    }

    #[Route('/tournaments/{id}', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $tournament = $this->tournaments->find($id);

        // Un brouillon répond comme un tournoi inexistant, pour ne rien révéler.
        if (!$tournament?->isPublic()) {
            throw new ApiError(404, 'tournament_not_found', 'Ce tournoi est introuvable.');
        }

        return new JsonResponse($tournament->toDetail());
    }
}
