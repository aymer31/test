<?php

namespace App\Search;

use App\Enum\TournamentAccess;
use App\Enum\TournamentStatus;
use App\Http\ApiError;
use Symfony\Component\HttpFoundation\Request;

/** Critères de recherche, lus et contrôlés depuis l'adresse de la requête. */
final readonly class TournamentSearch
{
    public const PAGE_SIZE = 20;
    private const MAX_QUERY_LENGTH = 100;
    private const MAX_PAGE = 10_000;

    public function __construct(
        public string $query = '',
        public bool $finished = false,
        public ?string $game = null,
        public ?string $platform = null,
        public ?TournamentAccess $access = null,
        public ?TournamentStatus $status = null,
        public int $page = 1,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $values = $request->query->all();
        $errors = [];
        $read = function (string $name) use ($values, &$errors): ?string {
            $value = $values[$name] ?? null;
            if (null === $value || '' === $value) {
                return null;
            }
            if (!\is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                $errors[$name] = 'Valeur illisible.';

                return null;
            }

            return $value;
        };

        $query = $read('q') ?? '';
        if (mb_strlen($query) > self::MAX_QUERY_LENGTH) {
            $errors['q'] = \sprintf('%d caractères maximum.', self::MAX_QUERY_LENGTH);
        }

        $scope = $read('scope') ?? 'active';
        if (!\in_array($scope, ['active', 'finished'], true)) {
            $errors['scope'] = 'Valeurs possibles : active, finished.';
        }

        $access = null;
        if (null !== $value = $read('access')) {
            $access = TournamentAccess::tryFrom($value);
            if (null === $access) {
                $errors['access'] = 'Valeurs possibles : free, whitelist.';
            }
        }

        $status = null;
        if (null !== $value = $read('status')) {
            $status = TournamentStatus::tryFrom($value);
            if (!\in_array($status, TournamentStatus::ACTIVE, true)) {
                $errors['status'] = 'Valeurs possibles : open, ready, running.';
            } elseif ('finished' === $scope) {
                $errors['status'] = 'Ce filtre ne s\'applique pas aux archives.';
            }
        }

        $page = filter_var($read('page') ?? '1', \FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_PAGE],
        ]);
        if (false === $page) {
            $errors['page'] = 'Un nombre entier à partir de 1 est attendu.';
        }

        $game = $read('game');
        $platform = $read('platform');

        if ($errors) {
            throw new ApiError(400, 'invalid_search', 'Certains critères de recherche sont invalides.', $errors);
        }

        return new self($query, 'finished' === $scope, $game, $platform, $access, $status, $page);
    }
}
