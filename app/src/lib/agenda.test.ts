import { expect, test } from 'vitest';
import type { TournamentSummary } from '../api/client';
import { groupByDate } from './agenda';

const now = new Date(2026, 11, 15, 10);
const at = (date: Date, status: TournamentSummary['status'] = 'open'): TournamentSummary => ({
  id: date.toISOString(),
  name: 'Test',
  game: { slug: 'magic', name: 'Magic' },
  theme: 'Standard',
  platform: 'Magic Arena',
  startsAt: date.toISOString(),
  maxPlayers: 16,
  access: 'free',
  status,
});

test('regroupe par jour, les tournois en cours à part', () => {
  const groups = groupByDate(
    [
      at(new Date(2026, 11, 14, 20), 'running'),
      at(new Date(2026, 11, 15, 12)),
      at(new Date(2026, 11, 15, 23, 59)),
      at(new Date(2026, 11, 16, 0, 1)),
      at(new Date(2026, 11, 19, 14)),
      at(new Date(2027, 0, 2, 14)),
    ],
    false,
    now,
  );
  expect(groups.map((g) => [g.label, g.items.length])).toEqual([
    ['En cours', 1],
    ['Aujourd’hui', 2],
    ['Demain', 1],
    ['Samedi 19 décembre', 1],
    ['Samedi 2 janvier 2027', 1],
  ]);
});

test('regroupe les archives par mois', () => {
  const groups = groupByDate(
    [at(new Date(2026, 10, 21), 'finished'), at(new Date(2026, 10, 2), 'finished'), at(new Date(2025, 10, 2), 'finished')],
    true,
    now,
  );
  expect(groups.map((g) => [g.label, g.items.length])).toEqual([
    ['Novembre 2026', 2],
    ['Novembre 2025', 1],
  ]);
});
