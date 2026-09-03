# Metrics & Event Logger API

A Laravel API service that accepts system events/metrics from external clients, processes them asynchronously via a queue, and exposes statistics over them.

- **Auth**: [Laravel Sanctum](https://laravel.com/docs/sanctum) token auth, one token per `Client`.
- **Ingestion**: `POST /api/events` validates the payload and dispatches a queued job — the client gets a `202` immediately, the row is written by a background worker.
- **Rate limiting**: a custom middleware limits requests per client per minute.
- **Stats**: each client can see its own aggregates; a client with the `stats:admin` token ability can see global aggregates across all clients.

## Requirements

- Docker and Docker Compose. No local PHP/Composer/MySQL installation needed — everything runs in containers.

## Installation

```bash
cp .env.example .env
docker compose up -d
```

That's it. On first boot the `app` container's entrypoint ([docker/php/entrypoint.sh](docker/php/entrypoint.sh)) automatically:

- runs `composer install` if `vendor/` is missing,
- generates `APP_KEY` if unset,
- runs pending migrations.

This brings up four services:

| Service | Purpose | Exposed on |
|---|---|---|
| `nginx` | Web server | `http://localhost:8080` (`DOCKER_APP_PORT` in `.env`) |
| `app` | PHP-FPM | internal only |
| `queue` | `php artisan queue:work` — processes event jobs | internal only |
| `mysql` | Database | `localhost:3306` (`DOCKER_DB_PORT` in `.env`) |

Composer is available inside the app container for any package work, e.g. `docker compose exec app composer require <package>`.

## Creating an API client

Clients authenticate with a Sanctum token. There's no signup endpoint — client *identities* are provisioned via artisan:

```bash
docker compose exec app php artisan client:create "My Client"
# or, to also grant access to the global admin stats endpoint:
docker compose exec app php artisan client:create "My Client" --admin
```

This prints an initial token plus a `client_id` and `secret` **once** — none of it is stored anywhere retrievable afterwards, so save it. The initial token works immediately; the `client_id`/`secret` pair is for the client to fetch its *own* new tokens later via `POST /api/login`, without needing CLI/admin access again.

## API

All endpoints require `Accept: application/json`. All except `/api/login` also require `Authorization: Bearer <token>`.

**`POST /api/login`** — exchanges a `client_id`/`secret` pair for a fresh token. Rate-limited to 6 attempts/minute per IP.

```bash
curl http://localhost:8080/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"client_id":1,"secret":"<secret>"}'
```

**`POST /api/events`** — requires the `events:write` token ability.

```bash
curl http://localhost:8080/api/events \
  -H "Authorization: Bearer <token>" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"event_type":"user.login","payload":{"ip":"1.2.3.4"}}'
```

`event_type` is a required string; `payload` is a required JSON object, capped at 32KB and 5 levels of nesting.

**`GET /api/stats`** — requires `stats:read`. Returns the authenticated client's own `total_events`, `events_by_type`, and `events_last_24h`.

**`GET /api/admin/stats`** — requires `stats:admin`. Same shape, plus `total_clients` and `events_by_client`, aggregated across every client.

## Configuration

| Env var | Default | Purpose |
|---|---|---|
| `CLIENT_RATE_LIMIT_PER_MINUTE` | `60` | Per-client request limit enforced by the rate-limit middleware |
| `EVENT_PROCESSING_DELAY_MS` | `300` | Artificial delay in the queue job, simulating processing load |

`DOCKER_*` variables in `.env` (`DOCKER_UID`, `DOCKER_GID`, `DOCKER_APP_PORT`, `DOCKER_DB_PORT`, `DOCKER_DB_DATABASE`, `DOCKER_DB_USERNAME`, `DOCKER_DB_PASSWORD`, `DOCKER_DB_ROOT_PASSWORD`) configure `docker-compose.yml` only — they're kept separate from this project's own `DB_*` variables so they don't collide with a non-Docker local setup (which defaults to sqlite).

## Running tests

```bash
docker compose exec app php artisan test
```

## License

Built on the [Laravel](https://laravel.com) framework, open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
