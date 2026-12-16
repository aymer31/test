import type { TournamentSummary } from '../api/client';

export interface AgendaGroup {
  key: string;
  label: string;
  items: TournamentSummary[];
}

const capitalize = (text: string) => text.charAt(0).toUpperCase() + text.slice(1);
const dayNumber = (date: Date) => Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()) / 86_400_000;

function dayLabel(date: Date, now: Date): string {
  const distance = dayNumber(date) - dayNumber(now);
  if (distance === 0) return 'Aujourd’hui';
  if (distance === 1) return 'Demain';
  return capitalize(
    new Intl.DateTimeFormat('fr-FR', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      ...(date.getFullYear() !== now.getFullYear() && { year: 'numeric' }),
    }).format(date),
  );
}

/**
 * Regroupe une liste déjà triée par le serveur, sans en changer l'ordre :
 * « En cours », puis un groupe par jour ; un groupe par mois pour les archives.
 */
export function groupByDate(items: TournamentSummary[], archives: boolean, now = new Date()): AgendaGroup[] {
  const groups: AgendaGroup[] = [];
  for (const item of items) {
    const date = new Date(item.startsAt);
    let key: string;
    let label: string;
    if (archives) {
      key = `${date.getFullYear()}-${date.getMonth()}`;
      label = capitalize(new Intl.DateTimeFormat('fr-FR', { month: 'long', year: 'numeric' }).format(date));
    } else if (item.status === 'running') {
      key = label = 'En cours';
    } else {
      key = String(dayNumber(date));
      label = dayLabel(date, now);
    }
    const last = groups.at(-1);
    if (last?.key === key) last.items.push(item);
    else groups.push({ key, label, items: [item] });
  }
  return groups;
}

export const formatTime = (iso: string) =>
  new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

export const formatShortDate = (iso: string) =>
  new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' }).format(new Date(iso));

export const formatFullDate = (iso: string) =>
  capitalize(new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full', timeStyle: 'short' }).format(new Date(iso)));
