# Guised Up — Real Connections Feed

An eight-hour assessment MVP with an Expo React Native Feed screen, a Laravel 13 API, a FastAPI embedding boundary, and PostgreSQL/pgvector. Feed ranking uses only authenticity, the authenticated viewer's relationship history, semantic similarity, and freshness—never global popularity totals.

- [Technical Solution Document](docs/TSD.md)
- [Final requirement matrix](docs/TSD.md#19-final-requirement-matrix)
- [AI usage and verification log](docs/AI_USAGE.md)
- [Implementation plan](PLAN.md)
- [Assignment](docs/ASSIGNMENT.md)
- [SQL challenge answers](sql/queries.sql)

## Submission status

Backend APIs, mock embedding integration, feed ranking, pgvector search, the Expo screen, tests, and SQL D1–D4 are implemented. The final audit passed 49 Laravel tests/166 assertions, 6 FastAPI tests, PHP/Python/mobile static checks, and a noninteractive Android export.

The deterministic mock driver is the verified local path. It is explicitly non-semantic. The real `sentence-transformers/all-MiniLM-L6-v2` driver is implemented but was not installed and loaded during verification and is not claimed working. The mobile app was not opened on a device, emulator, or browser.

## Prerequisites

- PHP `8.3+` with Composer 2 and PostgreSQL PDO support
- Docker with Compose, or PostgreSQL with the pgvector extension already installed
- Python 3.14 and virtual-environment support
- Node.js 22 and npm 10
- Optional for manual mobile use: Android Studio emulator or Expo Go on a LAN-connected Android device

Audit environment: PHP 8.5.8, Composer 2.10.2, Python 3.14.6, Node 22.22.2, npm 10.9.7, Expo SDK 57, and PostgreSQL 17/pgvector configuration.

## Environment configuration

Local `.env` files are ignored at every repository depth. Commit only the example files.

| File | Purpose | Important values |
|---|---|---|
| root `.env` | Docker Compose substitution only | `POSTGRES_*`, `POSTGRES_PORT` |
| `backend/.env` | Laravel runtime | `DB_*`, `EMBEDDING_SERVICE_URL`, timeout, expected dimensions/model/driver |
| process environment for FastAPI | Embedding driver selection | `EMBEDDING_DRIVER=mock` for the verified path |
| `mobile/.env` | Expo public client configuration | `EXPO_PUBLIC_API_URL`; never put a secret in `EXPO_PUBLIC_*` |

The verified metadata pair is:

```dotenv
EMBEDDING_DRIVER=mock
EMBEDDING_EXPECTED_DRIVER=mock
EMBEDDING_EXPECTED_MODEL=mock-deterministic-v1
EMBEDDING_EXPECTED_DIMENSIONS=384
```

The unverified real-driver pair is `sentence_transformer` with model `sentence-transformers/all-MiniLM-L6-v2`. Laravel rejects any driver/model/dimension mismatch.

## First-time setup

### 1. PostgreSQL with pgvector

From the repository root:

```bash
cp .env.example .env
docker compose up -d postgres
docker compose ps
```

If using an existing PostgreSQL instance instead, create the database/user, ensure the server permits `CREATE EXTENSION vector`, and put its connection values in `backend/.env`.

### 2. FastAPI mock environment

The mock requirements avoid installing the large, unverified sentence-transformer/Torch stack:

```bash
cd embedding-service
python3 -m venv .venv
.venv/bin/pip install -r requirements-mock.txt
```

To install the intended real-driver dependency as well, use `requirements.txt` instead. That path may download large native/model assets and was not verified in this repository audit.

### 3. Laravel

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
```

`migrate:fresh` deletes existing data. For a non-destructive existing environment, use `php artisan migrate --seed` when appropriate.

### 4. Expo mobile

```bash
cd mobile
npm install
cp .env.example .env
```

The example uses the standard Android Studio emulator address:

```dotenv
EXPO_PUBLIC_API_URL=http://10.0.2.2:8000/api
```

For a physical device, replace `10.0.2.2` with the development machine's LAN IP. Do not use `127.0.0.1` on Android; it points to the device/emulator itself.

## Start order

Use separate terminals and start services in this order.

1. PostgreSQL:

   ```bash
   docker compose up -d postgres
   ```

2. Verified FastAPI mock on port 8001:

   ```bash
   cd embedding-service
   EMBEDDING_DRIVER=mock .venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8001
   ```

   Check it with `curl http://127.0.0.1:8001/health`. Expected metadata is `driver=mock`, `model=mock-deterministic-v1`, `dimensions=384`, and `semantic=false`.

3. Laravel on port 8000:

   ```bash
   cd backend
   php artisan serve --host=0.0.0.0 --port=8000
   ```

4. Expo:

   ```bash
   cd mobile
   npx expo start --lan
   ```

   Press `a` for an available Android emulator, or scan the QR code with Expo Go on a physical Android device. Web additionally needs compatible Expo web dependencies and Laravel CORS configuration and was not verified.

## Seeded development credentials

Both accounts use the development-only password `password`.

| Name | Username | Email | Mobile use |
|---|---|---|---|
| Maya Sharma | `maya` | `maya@guisedup.test` | Automatic Expo login |
| Arjun Mehta | `arjun` | `arjun@guisedup.test` | Secondary seeded user |

The mobile login also sends `device_name=expo-demo`. Tokens are held in memory only.

## API endpoints

Laravel is the only client-facing API. All routes except login require `Authorization: Bearer <token>`.

| Method | Endpoint | Result |
|---|---|---|
| `POST` | `/api/login` | Issue a Sanctum token; throttled to 10 requests/minute |
| `GET` | `/api/health` | Authenticated user ID, database status, Laravel version |
| `POST` | `/api/posts` | Embed and create text plus optional HTTP(S) image URL; `201` |
| `POST` | `/api/interactions` | Store `view`, `reaction`, or `reply`; `201` |
| `GET` | `/api/feed?page=1` | Ranked feed, 20 per page |
| `GET` | `/api/search?q=train` | Up to 10 model-compatible pgvector results |

### Login

```bash
curl -sS http://127.0.0.1:8000/api/login \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -d '{"email":"maya@guisedup.test","password":"password","device_name":"curl-demo"}'
```

Copy the returned token for subsequent requests.

### Create a compatible mock post

Fresh seed posts intentionally use `embedding_model=seed-fixture-v1`. Search correctly excludes them when the query uses `mock-deterministic-v1`. Create at least one post through the running API before demonstrating mock search:

```bash
curl -sS http://127.0.0.1:8000/api/posts \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer <TOKEN>' \
  -d '{"text":"I missed my train and shared tea with strangers at the station."}'
```

Raw embeddings are never returned. If FastAPI is unavailable or returns invalid metadata/dimensions, Laravel returns `503` and stores no post.

### Feed and ranking

```bash
curl -sS 'http://127.0.0.1:8000/api/feed?page=1' \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer <TOKEN>'
```

Laravel considers at most 200 posts from the last 30 days and ranks them with:

```text
final_score =
    0.35 * relationship_depth
  + 0.30 * semantic_similarity
  + 0.20 * authenticity_score
  + 0.15 * freshness_score
```

Only the authenticated viewer's interaction history affects relationship and semantic components. Global engagement totals never affect ranking. Full component definitions are in the [TSD](docs/TSD.md#9-feed-ranking-in-plain-english).

### Interaction

```bash
curl -sS http://127.0.0.1:8000/api/interactions \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer <TOKEN>' \
  -d '{"post_id":1,"type":"reaction"}'
```

Laravel always derives `user_id` from the Sanctum token. Repeated events are allowed.

### Semantic search

```bash
curl -sS -G http://127.0.0.1:8000/api/search \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer <TOKEN>' \
  --data-urlencode 'q=train last week'
```

Search validates 2–200 characters, keeps the temporal phrase inside the embedded query, filters by date/model in SQL, orders by pgvector cosine distance, and returns normalized similarity. It recognizes exactly `today`, `yesterday`, and `last week`; the latter means a rolling seven days through now.

## Mobile behavior and networking

The single dark Feed screen automatically logs in as Maya, fetches `/api/feed`, renders a `FlatList`, paginates 20 items at a time, supports guarded infinite scroll and pull-to-refresh, shows debounced inline search results, cancels stale search, restores retained feed pages when cleared, and posts reactions with duplicate in-flight protection. Loading, empty, search-empty, error, retry, and pagination-loading states are implemented.

On Fedora with `firewalld`, determine the active zone before adding temporary development ports:

```bash
sudo firewall-cmd --get-active-zones
sudo firewall-cmd --zone=<active-zone> --add-port=8000/tcp
sudo firewall-cmd --zone=<active-zone> --add-port=8081/tcp
```

Only Laravel needs port 8001 access. A phone needs ports 8000 and 8081 reachable, must share the LAN, and may fail on a network with client isolation.

## Tests and quality checks

PostgreSQL/pgvector must be reachable for the Laravel feature suite.

```bash
cd backend
php artisan test
vendor/bin/pint --test
php artisan route:list --path=api -v
composer validate --strict

cd ../embedding-service
.venv/bin/pytest
.venv/bin/ruff check app tests
.venv/bin/mypy app tests
.venv/bin/pip check

cd ../mobile
npx tsc --noEmit
npm run lint
CI=1 npx expo export --platform android --output-dir /tmp/guisedup-android-export

cd ..
docker compose config
```

Final audited results are recorded in [docs/AI_USAGE.md](docs/AI_USAGE.md) and the [TSD verification table](docs/TSD.md#14-verification-strategy-and-audited-results).

## Known limitations

- Real sentence-transformer inference is unverified; the verified mock is non-semantic.
- Seed vectors are fixtures under `seed-fixture-v1`, so mock search needs a post created through `/api/posts`.
- The Expo application was exported but not opened on a device, emulator, or web browser; it has no automated mobile tests.
- Mobile provides no post composer or production authentication flow; tokens are not persisted securely.
- Authenticity is only a documented text heuristic, not genuine-authenticity detection; images are not analyzed.
- Feed candidates are capped at 200 recent posts and use page-based pagination; there are no privacy/follow rules, caches, queues, or production abuse controls.
- Real pgvector index performance/recall has not been benchmarked on representative data.
- npm previously reported 10 moderate dependency advisories; no automatic force-fix was applied because it could introduce unreviewed breaking changes.
- The required explanation video and external private-repository submission remain incomplete.

## Demo video

[Demo video — replace this placeholder before submission](REPLACE_WITH_DEMO_VIDEO_URL)

The assignment marks the explanation video as mandatory. Do not submit until this placeholder is replaced with an accessible private video URL.
