import { useCallback } from 'react';
import { Link, useParams } from 'react-router-dom';
import { getTournament } from '../api/client';
import { formatFullDate } from '../lib/agenda';
import { accessLabels, statusLabels } from '../lib/labels';
import { useLoad } from '../lib/useLoad';

export function TournamentScreen() {
  const { id = '' } = useParams();
  const load = useCallback((signal: AbortSignal) => getTournament(id, signal), [id]);
  const { data: t, error, retry } = useLoad(load);

  if (error) {
    const missing = error.status === 404;
    return (
      <main className="page notice" role="alert">
        <h1>{missing ? 'Tournoi introuvable' : 'Le tournoi n’a pas pu être chargé'}</h1>
        <p>{missing ? 'Le lien est peut-être incomplet, ou le tournoi n’est pas encore publié.' : error.message}</p>
        {missing
          ? <Link className="button" to="/">Chercher un tournoi</Link>
          : <button className="button" type="button" onClick={retry}>Réessayer</button>}
      </main>
    );
  }
  if (!t) return <main className="page" aria-busy="true" />;

  return (
    <main>
      <header className="mat">
        <div className="page">
          <h1>{t.name}</h1>
          <p className="lead">{formatFullDate(t.startsAt)}</p>
          <span className={`status ${t.status}`}>{statusLabels[t.status]}</span>
        </div>
      </header>
      <div className="page detail">
        <div>
          {t.presentation && <section><h2>Présentation</h2><p className="text">{t.presentation}</p></section>}
          <section><h2>Règles</h2><p className="text">{t.rules || 'L’organisateur n’a pas encore écrit les règles.'}</p></section>
        </div>
        <dl>
          <dt>Jeu</dt><dd>{t.game.name}</dd>
          <dt>Thème</dt><dd>{t.theme}</dd>
          <dt>Plateforme</dt><dd>{t.platform}</dd>
          <dt>Participation</dt><dd>{accessLabels[t.access]}</dd>
          <dt>Places</dt><dd>{t.maxPlayers} joueurs maximum</dd>
          <dt>Deck list</dt><dd>{t.deckListRequired ? 'Demandée à l’inscription' : 'Non demandée'}</dd>
        </dl>
      </div>
    </main>
  );
}
