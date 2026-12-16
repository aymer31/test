# Tournois

Application de gestion de tournois de cartes : serveur PHP (Symfony), client TypeScript (React), base PostgreSQL.

## Démarrer

Avec [Docker](https://docs.docker.com/get-started/get-docker/) installé, à la racine du projet :

```sh
docker compose up
```

Puis ouvrir <http://localhost:5173>. Le premier lancement télécharge tout et prend quelques minutes. Il crée la base et y ajoute des tournois fictifs, dont les dates partent du jour du lancement.

Repartir d'une base neuve : `docker compose down --volumes`, puis `docker compose up`.

### Sans Docker

Il faut PHP 8.3 ou plus récent (extensions `intl` et `pdo_pgsql`), Composer, Node 22 et PostgreSQL 16, avec un utilisateur `tournois` autorisé à créer des bases.

```sh
cd api
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:catalog:import
php bin/console app:demo:load
php -S 127.0.0.1:8000 -t public
```

Dans un second terminal :

```sh
cd app
npm install
npm run dev
```

Si la connexion à la base diffère, copier la ligne `DATABASE_URL` de `api/.env` dans `api/.env.local` et l'adapter.

## Où se trouve quoi

| Dossier | Contenu |
| --- | --- |
| `api/src/Controller` | Adresses de l'API |
| `api/src/Search` | Critères et simplification du texte cherché |
| `api/src/Repository` | Requêtes en base |
| `api/data/games.yaml` | Jeux, thèmes et plateformes proposés |
| `app/src/screens` | Écrans |
| `app/src/api` | Appels au serveur ; `schema.d.ts` est généré, ne pas le modifier |
| `docs/openapi.yaml` | Contrat entre le serveur et le client |

## Tâches courantes

| Besoin | Commande |
| --- | --- |
| Tester le serveur | `composer test` dans `api/` |
| Tester le client | `npm test` dans `app/` |
| Ajouter un jeu | Modifier `games.yaml`, puis `php bin/console app:catalog:import` |
| Changer l'API | Modifier `openapi.yaml`, puis `npm run api:types` dans `app/` |
| Changer la base | Modifier une entité, puis `php bin/console doctrine:migrations:diff` |

Avec Docker, préfixer par `docker compose exec api` ou `docker compose exec app`, par exemple `docker compose exec api composer test`.

## Avancement

| Exigence | État |
| --- | --- |
| RE-01, RE-02 : recherche, filtres, tri | Fait |
| RE-03 : page publique d'un tournoi | Fait, sans participants ni tableau |
| RE-04 : archives | Fait, en avance sur le lot 5 |
| EV-07 : jeux modifiables sans toucher au code | Fait |
| EV-01 à EV-04 : création d'un événement | Étape suivante |
