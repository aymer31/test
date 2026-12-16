import { useCallback, useEffect, useMemo, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { listGames, searchTournaments, type Game, type SearchParams } from '../api/client';
import { groupByDate } from '../lib/agenda';
import { useLoad } from '../lib/useLoad';
import { Agenda } from './Agenda';

const FILTERS = ['q', 'game', 'platform', 'access', 'status'] as const;

/** Plateformes du jeu choisi, ou toutes sans doublon (« En présentiel » existe pour chaque jeu). */
function platformOptions(games: Game[], slug: string) {
  const source = slug ? games.filter((game) => game.slug === slug) : games;
  return [...new Map(source.flatMap((game) => game.platforms).map((p) => [p.slug, p])).values()];
}

export function HomeScreen() {
  // L'adresse contient tous les critères : une recherche se partage et survit au bouton Retour.
  const [params, setParams] = useSearchParams();
  const value = (name: string) => params.get(name) ?? '';
  const archives = value('scope') === 'finished';
  const search = params.toString();

  const { data: games = [] } = useLoad(listGames);
  const load = useCallback(
    (signal: AbortSignal) => searchTournaments(Object.fromEntries(new URLSearchParams(search)) as SearchParams, signal),
    [search],
  );
  const { data, error, loading, retry } = useLoad(load);
  const groups = useMemo(() => (data ? groupByDate(data.items, archives) : []), [data, archives]);

  const update = useCallback(
    (changes: Record<string, string>, replace = false) =>
      setParams(
        (current) => {
          const next = new URLSearchParams(current);
          next.delete('page');
          for (const [key, text] of Object.entries(changes)) {
            if (text) next.set(key, text);
            else next.delete(key);
          }
          return next;
        },
        { replace },
      ),
    [setParams],
  );

  // Le champ réagit tout de suite ; la recherche part après une courte pause.
  const urlQuery = value('q');
  const [query, setQuery] = useState(urlQuery);
  useEffect(() => setQuery(urlQuery), [urlQuery]);
  useEffect(() => {
    if (query === urlQuery) return;
    const timer = setTimeout(() => update({ q: query }, true), 250);
    return () => clearTimeout(timer);
  }, [query, urlQuery, update]);

  function chooseGame(slug: string) {
    const kept = platformOptions(games, slug).some((p) => p.slug === value('platform'));
    update({ game: slug, ...(!kept && { platform: '' }) });
  }

  const page = data?.page ?? 1;
  const filtered = FILTERS.some((name) => value(name));
  const reset = () => {
    setQuery('');
    setParams(archives ? { scope: 'finished' } : {});
  };
  const goTo = (target: number) => {
    update({ page: target > 1 ? String(target) : '' });
    window.scrollTo(0, 0);
  };

  return (
    <main>
      <header className="mat">
        <div className="page">
          <h1>{archives ? 'Retrouver un tournoi terminé' : 'Trouver un tournoi'}</h1>
          <form
            role="search"
            onSubmit={(event) => {
              event.preventDefault();
              update({ q: query }, true);
            }}
          >
            <label className="searchbox">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" /><path d="m15.5 15.5 5 5" /></svg>
              <span className="sr-only">Nom, jeu ou plateforme</span>
              <input
                type="search"
                value={query}
                maxLength={100}
                placeholder="Nom, jeu ou plateforme"
                onChange={(event) => setQuery(event.target.value)}
              />
            </label>
            <div className="filters">
              <label>
                Jeu
                <select value={value('game')} onChange={(e) => chooseGame(e.target.value)}>
                  <option value="">Tous</option>
                  {games.map((g) => <option key={g.slug} value={g.slug}>{g.name}</option>)}
                </select>
              </label>
              <label>
                Plateforme
                <select value={value('platform')} onChange={(e) => update({ platform: e.target.value })}>
                  <option value="">Toutes</option>
                  {platformOptions(games, value('game')).map((p) => <option key={p.slug} value={p.slug}>{p.name}</option>)}
                </select>
              </label>
              <label>
                Participation
                <select value={value('access')} onChange={(e) => update({ access: e.target.value })}>
                  <option value="">Toutes</option>
                  <option value="free">Entrée libre</option>
                  <option value="whitelist">Liste blanche</option>
                </select>
              </label>
              {!archives && (
                <label className="check">
                  <input
                    type="checkbox"
                    checked={value('status') === 'open'}
                    onChange={(e) => update({ status: e.target.checked ? 'open' : '' })}
                  />
                  Inscriptions ouvertes
                </label>
              )}
            </div>
          </form>
        </div>
      </header>

      <div className="page results" aria-busy={loading}>
        <div className="results-head">
          <p role="status">
            {data && !error && (data.total === 0 ? 'Aucun tournoi' : `${data.total} tournoi${data.total > 1 ? 's' : ''}`)}
          </p>
          <div className="scope" role="group" aria-label="Période">
            <button type="button" aria-pressed={!archives} onClick={() => update({ scope: '' })}>À venir et en cours</button>
            <button type="button" aria-pressed={archives} onClick={() => update({ scope: 'finished', status: '' })}>Archives</button>
          </div>
        </div>

        {error ? (
          <div className="notice" role="alert">
            <h2>La liste n’a pas pu être chargée</h2>
            <p>{error.message}</p>
            <button className="button" type="button" onClick={error.status === 400 ? reset : retry}>
              {error.status === 400 ? 'Effacer les critères' : 'Réessayer'}
            </button>
          </div>
        ) : data && data.items.length === 0 ? (
          <div className="notice">
            <h2>{filtered ? 'Aucun tournoi ne correspond' : archives ? 'Aucun tournoi terminé' : 'Aucun tournoi prévu'}</h2>
            <p>
              {filtered
                ? 'Essayez un mot plus court ou retirez un filtre.'
                : archives
                  ? 'Les tournois apparaîtront ici une fois terminés.'
                  : 'Les prochains tournois publiés apparaîtront ici.'}
            </p>
            {(filtered || page > 1) && <button className="button" type="button" onClick={reset}>Effacer les critères</button>}
          </div>
        ) : (
          <Agenda groups={groups} archives={archives} />
        )}

        {data && !error && data.items.length > 0 && data.pageCount > 1 && (
          <nav className="pages" aria-label="Pages de résultats">
            <button type="button" disabled={page <= 1} onClick={() => goTo(page - 1)}>Précédents</button>
            <span>Page {page} sur {data.pageCount}</span>
            <button type="button" disabled={page >= data.pageCount} onClick={() => goTo(page + 1)}>Suivants</button>
          </nav>
        )}
      </div>
    </main>
  );
}
