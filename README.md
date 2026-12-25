# anime

A [personal-hub](https://github.com/tkotosz/personal-hub) app built with the
[Turnout](https://turnout.readthedocs.io/) framework: the owner's anime list, which is kept at
[MyAnimeList](https://myanimelist.net/). The list stays there; this service changes it for the hub.

- **Plan an anime** (`planAnime(malId)`): put on the list as plan to watch. MyAnimeList's own call
  replaces the status of an anime that is on the list, so the list is asked first, and one that is on
  it keeps its status (`added: false`, with the status it has). The two calls are not one: a change made
  elsewhere in the moment between them is overwritten.
- **A season's anime to decide about** (`animeSeason(season: NEXT | THIS)`): those that start in it, asked at
  MyAnimeList each time, the most popular first. Left out: what is on the owner's list with any status, music
  videos, advertisements and trailers, and what goes on from an earlier season.
- **Pass on an anime** (`passAnime`, `bringBackAnime`): not interested. Only the hub knows; seasons and decks tell
  them apart.
- **A deck of any list** (`makeAnimeDeck`, `animeDecks`, `animeDeck(id)`, `deleteAnimeDeck`): the anime of a video or an
  article, by their numbers, to decide about like a season's. Left out, and told when it is made: what is on the list
  and what was passed on before. A deck with nothing left to decide is no longer listed.
- **Which anime are meant by some titles** (`animeSearch(titles)`), up to 25 at once, searched at MyAnimeList, whose
  search takes 3 to 64 characters: a longer title is cut, a shorter one finds nothing.
- **What the list says of an anime** (`animeListEntry(malId)`), asked at MyAnimeList each time.
- **Admin GraphQL** at `/graphql/admin` (`schema/admin.graphql`). What goes wrong is a user error:
  `INVALID`, `NOT_FOUND`, `NOT_CONNECTED` (the owner connects or grants the account) or `UNAVAILABLE`
  (MyAnimeList or connections did not answer: try again later).
- **What is kept:** the numbers of the anime passed on, and the decks (name, address, numbers), in PostgreSQL. No
  titles of anime, no copy of the list; no worker, no events.
- `GET /health`, `GET /metrics`; JSON logs, traces, migrations in the `-migrate` container, as personal-hub's service contract asks.

## The account at MyAnimeList

`public/connections.yaml` says what the service needs: the provider `myanimelist-account`, an OAuth
login with the scope `write:users`, MyAnimeList's only one. The hub's connections service keeps the
login, renews it and gives the service a token; here it is kept in memory for at most five minutes.

1. An app at MyAnimeList (<https://myanimelist.net/apiconfig>) of the type "web", which has a client secret, with
   the redirect address `https://admin.<domain>/connections/callback`.
2. On the hub's Connections screen: a connection with the app's client id and secret, connected and
   granted to `anime`.

MyAnimeList supports PKCE's `plain` method only: connections 0.5.0 or later is needed.

## Failed runs

A run where a step threw (a request, a command, a use case run from a resolver) is kept as a file
in `var/traces/`, on the volume `anime-traces` (it lasts across versions). Only the failed runs,
without values (requests and data may be personal): what ran, on which rail, how long, and what
threw where. At most 200 a pipeline, the oldest removed first. The tests keep none. Every run and stage is also a span in the
traces (`tkotosz/turnout-opentelemetry`), inside the request's span.

The log line of a step that threw names its run (`runId` beside `traceId`);
so does its span in the monitoring (`turnout.run_id`). The run's file is
`var/traces/<pipeline>/<runId>.json`, its pipeline's document in `var/traces/_pipelines/`.

To replay one, copy the pipeline's folder and `_pipelines/` from where it runs (personal-hub's
`bin/run-fetch anime <run id>` does, and prints the folder), then, here, on the host:

```sh
vendor/bin/turnout view --traces <that folder>   # on boards, in the browser
vendor/bin/turnout run <run id> --traces <that folder>   # as text
```

In a running container: `vendor/bin/turnout runs --failed`.

## Working on it

```sh
make test      # Behat and PHPUnit
make lint      # PHPStan (level max, the layers) and PHPCS
```

They need only Docker (the tests bring a PostgreSQL of their own), and never call MyAnimeList. To run a checkout on a local personal-hub:
`make dev service=anime` there; its `make contract-verify` checks the service with the others.

## The image

`tkotosz/personal-hub-anime:X.Y.Z`, published by the release `vX.Y.Z`. HTTP on port 8080:
`/graphql/admin`, `/connections.yaml`, `/health`, `/metrics`. It asks `api.myanimelist.net` over HTTPS.

| Setting | What it is |
|---|---|
| `DATABASE_URL` | Its database, `postgresql://user:password@host:5432/database` |
| `SERVICE_TOKEN` | Who it is to the connections service |
| `CONNECTIONS_URL` | The connections service, `http://connections:8080` when not set |
| `OTEL_*` | OpenTelemetry's own settings; off without `OTEL_PHP_AUTOLOAD_ENABLED=true` |

`vendor/bin/turnout db:migrate` runs once before each new version starts.

It writes to `/tmp` and to `/app/var/traces` ("Failed runs"), the volume `anime-traces` on the hub.

## Layout and tests

As the Turnout skeleton (see `AGENTS.md`): `src/Domain/`, `src/Application/<UseCase>/` (`PlanAnime`,
`ShowListEntry`, `ShowSeason`, `PassAnime`, `BringBackAnime`, `FindAnime`, `MakeDeck`, `ShowDecks`, `ShowDeck`,
`DeleteDeck`), `src/Infrastructure/` (MyAnimeList, PostgreSQL, in
memory), and the ways in, `src/Presentation/Http/` and `src/Presentation/Cli/` (`db:migrate`).
The five kinds of tests: `features/` (Behat), `tests/Unit/`, `tests/Ports/`, `tests/Contract/` (in memory,
HTTP on a played MyAnimeList, PostgreSQL), `tests/EndToEnd/`.
