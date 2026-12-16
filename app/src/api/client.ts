import type { components, paths } from './schema';

export type Game = components['schemas']['Game'];
export type TournamentSummary = components['schemas']['TournamentSummary'];
export type Tournament = components['schemas']['Tournament'];
export type TournamentPage = components['schemas']['TournamentPage'];
export type SearchParams = NonNullable<paths['/tournaments']['get']['parameters']['query']>;

export class ApiError extends Error {
  constructor(
    readonly status: number,
    readonly code: string,
    message: string,
  ) {
    super(message);
  }
}

async function get<T>(path: string, signal?: AbortSignal): Promise<T> {
  let response: Response;
  try {
    response = await fetch(`/api/v1${path}`, { signal, headers: { Accept: 'application/json' } });
  } catch (error) {
    if (signal?.aborted) throw error;
    throw new ApiError(0, 'network', 'Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.');
  }
  const body = await response.json().catch(() => null);
  if (!response.ok || body === null) {
    throw new ApiError(
      response.status,
      body?.error?.code ?? 'server_error',
      body?.error?.message ?? 'Le serveur a rencontré un problème. Réessayez dans un instant.',
    );
  }
  return body as T;
}

export const listGames = (signal?: AbortSignal) =>
  get<{ items: Game[] }>('/games', signal).then((body) => body.items);

export function searchTournaments(params: SearchParams, signal?: AbortSignal) {
  const query = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== '') query.set(key, String(value));
  }
  return get<TournamentPage>(`/tournaments?${query}`, signal);
}

export const getTournament = (id: string, signal?: AbortSignal) =>
  get<Tournament>(`/tournaments/${encodeURIComponent(id)}`, signal);
