<?php

namespace App\Tests\Api;

use App\Catalog\CatalogImporter;
use App\Entity\Game;
use App\Entity\Tournament;
use App\Enum\TournamentAccess;
use App\Enum\TournamentStatus;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TournamentApiTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        // Chaque test s'exécute dans une transaction annulée à la fin.
        $this->em->getConnection()->beginTransaction();
        self::getContainer()->get(CatalogImporter::class)->import();
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testListsOnlyActiveTournamentsRunningFirstThenSoonest(): void
    {
        $this->add('Loin', days: 9);
        $this->add('Proche', days: 1);
        $this->add('Lancé', days: 5, status: TournamentStatus::Running);
        $this->add('Prêt', days: 3, status: TournamentStatus::Ready);
        $this->add('Brouillon', status: TournamentStatus::Draft);
        $this->add('Fini', status: TournamentStatus::Finished);
        $this->add('Annulé', status: TournamentStatus::Cancelled);

        self::assertSame(['Lancé', 'Proche', 'Prêt', 'Loin'], $this->names('/tournaments'));
    }

    public function testArchivesListFinishedTournamentsMostRecentFirst(): void
    {
        $this->add('Ancien', days: -30, status: TournamentStatus::Finished);
        $this->add('Récent', days: -2, status: TournamentStatus::Finished);
        $this->add('À venir');

        self::assertSame(['Récent', 'Ancien'], $this->names('/tournaments?scope=finished'));
    }

    #[DataProvider('searches')]
    public function testSearch(string $query, array $expected): void
    {
        $this->add('Coupe d\'été', game: 'pokemon', platform: 'tcg-live', days: 1);
        $this->add('Coupe Zéro', game: 'yu-gi-oh', platform: 'master-duel', days: 2);
        $this->add('100 % Magic', game: 'magic', platform: 'presentiel', days: 3, access: TournamentAccess::Whitelist);

        self::assertSame($expected, $this->names('/tournaments?'.$query));
    }

    public static function searches(): iterable
    {
        yield 'nom sans accent' => ['q=ete', ['Coupe d\'été']];
        yield 'jeu sans ponctuation' => ['q=yugioh', ['Coupe Zéro']];
        yield 'jeu en trois mots' => ['q=yu+gi+oh', ['Coupe Zéro']];
        yield 'plateforme' => ['q=MASTER', ['Coupe Zéro']];
        yield 'tous les mots sont requis' => ['q=coupe+pokemon', ['Coupe d\'été']];
        yield 'joker SQL sans effet' => ['q=c%25e', []];
        yield 'aucun résultat' => ['q=inconnu', []];
        yield 'filtre jeu' => ['game=magic', ['100 % Magic']];
        yield 'filtre plateforme' => ['platform=presentiel', ['100 % Magic']];
        yield 'filtre accès' => ['access=whitelist', ['100 % Magic']];
        yield 'filtres combinés' => ['game=pokemon&access=whitelist', []];
        yield 'champs vides ignorés' => ['q=&game=&access=whitelist', ['100 % Magic']];
    }

    public function testStatusFilter(): void
    {
        $this->add('Ouvert');
        $this->add('En cours', status: TournamentStatus::Running);

        self::assertSame(['Ouvert'], $this->names('/tournaments?status=open'));
    }

    public function testPagination(): void
    {
        for ($i = 1; $i <= 21; ++$i) {
            $this->add("Tournoi $i", days: $i);
        }

        $first = $this->get('/tournaments');
        self::assertCount(20, $first['items']);
        self::assertSame([21, 2], [$first['total'], $first['pageCount']]);
        self::assertSame(['Tournoi 21'], $this->names('/tournaments?page=2'));
    }

    public function testInvalidCriteriaAreReportedByField(): void
    {
        $body = $this->get('/tournaments?access=x&status=draft&page=0&scope=y&q[]=1', 400);

        self::assertSame('invalid_search', $body['error']['code']);
        self::assertEqualsCanonicalizing(['access', 'status', 'page', 'scope', 'q'], array_keys($body['error']['fields']));
    }

    public function testShowsPublicTournamentButHidesDraft(): void
    {
        $public = $this->add('Visible');
        $draft = $this->add('Caché', status: TournamentStatus::Draft);

        $body = $this->get('/tournaments/'.$public->toSummary()['id']);
        self::assertSame('Visible', $body['name']);
        self::assertArrayHasKey('rules', $body);

        $this->get('/tournaments/'.$draft->toSummary()['id'], 404);
        $this->get('/tournaments/pas-un-identifiant', 404);
    }

    public function testCatalogImportTwiceCreatesNoDuplicate(): void
    {
        self::getContainer()->get(CatalogImporter::class)->import();

        $games = $this->get('/games')['items'];
        self::assertSame(['magic', 'pokemon', 'yu-gi-oh'], array_column($games, 'slug'));
        self::assertSame(['master-duel', 'duel-links', 'presentiel'], array_column($games[2]['platforms'], 'slug'));
    }

    private function add(
        string $name,
        string $game = 'magic',
        string $platform = 'arena',
        int $days = 1,
        TournamentStatus $status = TournamentStatus::Open,
        TournamentAccess $access = TournamentAccess::Free,
    ): Tournament {
        $entity = $this->em->getRepository(Game::class)->findOneBy(['slug' => $game]);
        $tournament = new Tournament(
            $name,
            $entity,
            'Standard',
            $entity->platform($platform)->name,
            $platform,
            new \DateTimeImmutable("$days days"),
            16,
            $access,
        );
        $tournament->status = $status;
        $this->em->persist($tournament);
        $this->em->flush();

        return $tournament;
    }

    private function get(string $path, int $status = 200): array
    {
        $this->client->request('GET', '/api/v1'.$path);
        self::assertResponseStatusCodeSame($status);

        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /** @return list<string> */
    private function names(string $path): array
    {
        return array_column($this->get($path)['items'], 'name');
    }
}
