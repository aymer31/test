import { Link } from 'react-router-dom';
import { formatShortDate, formatTime, type AgendaGroup } from '../lib/agenda';
import { accessLabels, statusLabels } from '../lib/labels';

/** Les tournois d'une même date, reliés à leur jour comme les matchs d'un tableau. */
export function Agenda({ groups, archives }: { groups: AgendaGroup[]; archives: boolean }) {
  return (
    <div className="agenda">
      {groups.map((group) => (
        <section key={group.key}>
          <h2>{group.label}</h2>
          <ul>
            {group.items.map((t) => (
              <li key={t.id}>
                <Link to={`/tournois/${t.id}`}>
                  <time dateTime={t.startsAt}>{archives ? formatShortDate(t.startsAt) : formatTime(t.startsAt)}</time>
                  <span className="what">
                    <strong>{t.name}</strong>
                    <span>{t.game.name}, {t.theme}</span>
                  </span>
                  <span className="where">{t.platform}</span>
                  <span className="who">
                    <span>{accessLabels[t.access]}</span>
                    <span>{t.maxPlayers} joueurs max.</span>
                  </span>
                  <span className={`status ${t.status}`}>{statusLabels[t.status]}</span>
                </Link>
              </li>
            ))}
          </ul>
        </section>
      ))}
    </div>
  );
}
