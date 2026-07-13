# Real Connections Feed — Technical Solution Document

Status: as-built MVP, audited 2026-07-13

## 1. Scope and outcome

This repository implements the assessment as one authenticated Expo React Native Feed screen, a Laravel 13 API, PostgreSQL 17 with pgvector, and a FastAPI service whose only responsibility is producing text embeddings. Laravel remains the client-facing API and owns validation, authentication, persistence, ranking, search orchestration, and response shaping.

The verified local path uses the deterministic `mock` embedding driver. It exercises the HTTP contract and 384-dimensional vector storage/query path, but its vectors are explicitly non-semantic. A `sentence_transformer` driver for `sentence-transformers/all-MiniLM-L6-v2` is implemented, but the real package and model were not loaded during this audit and are not claimed verified.

## 2. Architecture

```text
┌────────────────────────────────────┐
│ Expo React Native / TypeScript     │
│ FeedScreen + FlatList              │
│ in-memory development token        │
└──────────────────┬─────────────────┘
                   │ HTTP + Sanctum Bearer token
                   │ client calls only /api/*
                   ▼
┌────────────────────────────────────┐
│ Laravel 13 API                     │
│ auth · validation · persistence    │
│ authenticity · feed · search       │
└───────────────┬───────────────┬────┘
                │ SQL           │ internal HTTP /embed
                ▼               ▼
┌──────────────────────┐   ┌──────────────────────────────┐
│ PostgreSQL 17        │   │ FastAPI embedding service    │
│ users                │   │ input validation             │
│ posts + vector(384)  │   │ one driver loaded at startup │
│ interactions         │   │ normalized 384-value output  │
│ Sanctum tokens       │   └──────────────┬───────────────┘
│ pgvector HNSW index  │                  │ selectable driver
└──────────────────────┘          ┌───────┴────────────────┐
                                  │ mock: verified         │
                                  │ sentence model:        │
                                  │ implemented, unverified│
                                  └────────────────────────┘
```

The FastAPI process has no database credentials. The mobile client never calls it directly. This keeps the trust boundary simple: Sanctum protects Laravel, and Laravel validates all embedding metadata before a vector can enter PostgreSQL or be used for search.

## 3. Component responsibilities

| Component | Responsibilities | Explicit non-responsibilities |
|---|---|---|
| Expo mobile | Development login, feed pagination, inline search, reactions, client states and presentation | Ranking, vector handling, durable token storage |
| Laravel | Public API, Sanctum, input validation, authenticity proxy, embedding contract validation, persistence, feed scoring, search and JSON shaping | Model inference, image analysis |
| FastAPI | Validate text, load one selected driver, produce normalized 384-dimensional embeddings, report readiness/metadata | Authentication, SQL, ranking, search filters, product logic |
| PostgreSQL/pgvector | Source of truth, relationships, constraints, filtered vector ordering | Application orchestration |

## 4. Database schema

The three domain tables use PostgreSQL `timestamp with time zone`. Sanctum keeps its standard token timestamp definitions, and Laravel maintains its normal `migrations` bookkeeping table.

### `users`

| Column | Type | Constraint/purpose |
|---|---|---|
| `id` | `bigint` identity | Primary key |
| `name` | `varchar(255)` | Display name |
| `username` | `varchar(50)` | Unique, required |
| `email` | `varchar(255)` | Unique, required |
| `password` | `varchar(255)` | Laravel password hash |
| `created_at`, `updated_at` | `timestamptz` | Laravel timestamps |

Relationships: one user has many authored posts and many performed interactions.

### `posts`

| Column | Type | Constraint/purpose |
|---|---|---|
| `id` | `bigint` identity | Primary key |
| `author_id` | `bigint` | FK to `users.id`, cascade delete |
| `text` | `text` | Required post body |
| `image_url` | `text`, nullable | Optional remote URL; no upload pipeline |
| `authenticity_score` | `real` | Default `0.5`, check constraint `[0,1]` |
| `embedding` | `vector(384)` | Required text embedding |
| `embedding_model` | `varchar(100)` | Compatibility identifier |
| `created_at`, `updated_at` | `timestamptz` | Laravel timestamps |

Relationships: each post belongs to one author and has many interactions.

Indexes:

- B-tree `(created_at, id)` for recent candidate scans and stable recency ordering.
- B-tree `(author_id, created_at)` for author history and SQL reporting.
- HNSW on `embedding vector_cosine_ops` for cosine nearest-neighbour access.

### `interactions`

| Column | Type | Constraint/purpose |
|---|---|---|
| `id` | `bigint` identity | Primary key |
| `user_id` | `bigint` | Actor FK to `users.id`, cascade delete |
| `post_id` | `bigint` | Target FK to `posts.id`, cascade delete |
| `type` | `varchar(20)` | Check: `view`, `reaction`, or `reply` |
| `created_at` | `timestamptz` | Event timestamp, defaults to current time |

There is intentionally no `updated_at`; interactions are immutable events. Repeated events remain separate rows.

Indexes:

- `(user_id, created_at)` for a viewer's history.
- `(post_id, type, created_at)` for per-post/type reporting.
- `(user_id, post_id, created_at)` for viewer/post history.

### `personal_access_tokens`

This is Sanctum's standard polymorphic token table: `tokenable_type`, `tokenable_id`, name, unique hashed token, nullable abilities/expiry/last-used timestamps, and Laravel timestamps. It includes the polymorphic lookup index, unique token index, and expiry index.

### Schema constraints and reproducibility

The migration sequence creates users, Sanctum tokens, enables `CREATE EXTENSION IF NOT EXISTS vector`, creates posts plus its `vector(384)` column/check/HNSW index, then creates interactions plus its type check. Seeders create two users, ten posts, and twenty interactions.

## 5. Why PostgreSQL with pgvector

pgvector was chosen because the MVP already needs relational joins, date filters, constraints, and transactions. Keeping vectors beside posts avoids another datastore, synchronization jobs, credentials, and consistency failure mode. PostgreSQL can apply model/date predicates and cosine ordering in one query.

The `vector(384)` type enforces the selected dimensionality at the database boundary. Search uses cosine distance with `<=>`; the API returns normalized similarity as `clamp(1 - distance / 2, 0, 1)`. The HNSW cosine index is present, although representative `EXPLAIN (ANALYZE, BUFFERS)` testing has not been performed and index use is not claimed for this tiny fixture dataset.

Feed ranking parses pgvector values safely in Laravel and computes candidate-to-history cosine similarity there because the MVP compares each candidate with at most five viewer-specific history vectors. Search remains in PostgreSQL because it is a top-10 nearest-neighbour query with SQL filtering.

## 6. FastAPI embedding design

`EMBEDDING_DRIVER` selects one of two drivers:

| Driver | Reported model | Semantics | Audit status |
|---|---|---|---|
| `mock` | `mock-deterministic-v1` | SHA-256-derived, deterministic, normalized, explicitly non-semantic | Verified |
| `sentence_transformer` | `sentence-transformers/all-MiniLM-L6-v2` | Intended semantic sentence embeddings | Contract stub tested; package/model not loaded |

The selected driver is constructed once in FastAPI's lifespan startup, not per request. `POST /embed` trims input, rejects blank text, caps it at 5,000 characters, normalizes output, and returns exactly 384 floats plus `dimensions`, `model`, and `driver`. `GET /health` reports readiness, selected metadata, whether the driver is semantic, and a useful startup error when initialization fails.

Laravel's `EmbeddingClient` uses configurable URL, timeout, expected dimensions, model, and driver. It rejects non-success HTTP responses, malformed JSON, wrong dimensions, mismatched metadata, booleans/non-numeric values, and non-finite values. Post creation returns `503` and writes no post if the contract fails. Search also returns `503` when query embedding fails.

## 7. API and authentication

The audited route list contains exactly six API routes:

| Method | Route | Auth | Behavior |
|---|---|---|---|
| `POST` | `/api/login` | Public, throttled 10/minute | Validate email/password/device name and issue a Sanctum bearer token |
| `GET` | `/api/health` | Sanctum | Return authenticated user ID, database status, Laravel version |
| `POST` | `/api/posts` | Sanctum | Validate content, calculate authenticity proxy, embed, persist, return `201` |
| `POST` | `/api/interactions` | Sanctum | Store `view`, `reaction`, or `reply` for authenticated actor; return `201` |
| `GET` | `/api/feed?page=N` | Sanctum | Rank recent candidates and return 20 per page with metadata |
| `GET` | `/api/search?q=...` | Sanctum | Return up to 10 compatible pgvector results |

There is no logout, registration, password reset, token refresh, or `/api/user` route in this MVP.

Sanctum personal access tokens are returned once by login and stored hashed in PostgreSQL. Mobile automatically logs in with the seeded Maya account and retains the plain token in module memory only. Every protected request sends `Authorization: Bearer <token>`. Laravel derives actor/viewer identity from the token; clients cannot choose `user_id`.

Raw embeddings are hidden by the model and omitted from manually shaped feed/search responses. Create-post responses include `embedding_model` for assessment visibility but never include the vector.

Contract shapes, omitting obvious scalar detail:

| Route | Request | Success response |
|---|---|---|
| Login | `{email, password, device_name?}` | `{token, token_type, user:{id,name,username,email}}` |
| Health | Bearer token | `{authenticated_user_id, database_status, laravel_version}` |
| Create post | `{text, image_url?}` | `201 {data:{id,text,image_url,authenticity_score,embedding_model,created_at,author}}` |
| Interaction | `{post_id, type}` | `201 {data:{id,post_id,type,created_at}}` |
| Feed | query `page` | `{data:[{post,author,viewer_has_reacted,ranking}], meta:{current_page,per_page,total,last_page,has_more}}` |
| Search | query `q` | `{data:[{post,author,authenticity_score,similarity}], meta:{query,interpreted_date_filter}}` |

Validation failures use Laravel's JSON `422` shape, missing/invalid authentication uses `401`, and embedding dependency failures use `503` without exposing internal vectors or upstream exception details.

## 8. Authenticity proxy

The implementation deliberately calls this a proxy, not a determination of genuine authenticity. It does not inspect images.

```text
score = 0.50
+ 0.15 when text length is 40..500 characters
+ 0.10 when a first-person term is present
- 0.10 when more than 3 hashtags are present
- 0.10 when more than 2 URLs are present
- 0.05 when at least 10 letters are present and >60% are uppercase
score = round(clamp(score, 0, 1), 2)
```

This heuristic is deterministic and explainable for an MVP. It must not be presented as detecting honesty, intent, image filtering, or safety.

## 9. Feed ranking in plain English

Laravel selects at most 200 posts created in the last 30 days, including the viewer's posts. It computes four bounded components for each candidate:

1. **Relationship depth:** only the authenticated viewer's interaction events contribute. Views add `0.2` points, reactions `1.0`, and replies `2.0`, grouped by the target post's author. Self-interactions are excluded. Points saturate with `1 - exp(-points / 10)`.
2. **Semantic similarity:** take at most five most recent distinct posts the viewer reacted to or replied to. Compare the candidate only with valid 384-dimensional history vectors having the same `embedding_model`; use the maximum cosine similarity normalized from `[-1,1]` to `[0,1]`. With no compatible valid history, use `0.5`.
3. **Authenticity score:** use the stored deterministic text proxy.
4. **Freshness:** compute `exp(-age_hours / 72)`, treating future timestamps as age zero.

Every component and the final value is clamped to `[0,1]`:

```text
final_score =
    0.35 * relationship_depth
  + 0.30 * semantic_similarity
  + 0.20 * authenticity_score
  + 0.15 * freshness_score
```

Global totals—views, reactions, replies, likes, shares, comments, followers, or any other popularity measure—never affect feed rank. Another user's interactions cannot alter the current viewer's relationship or semantic components.

Results are sorted by `final_score DESC`, `created_at DESC`, then `id DESC`, and sliced into 20-item pages after ranking.

## 10. Feed ranking pseudocode

```text
function feed(viewer, page):
    now = current_time()
    candidates = newest 200 posts where created_at >= now - 30 days

    relationship_points = {}
    for event in interactions where event.user_id == viewer.id:
        author = event.post.author_id
        if author == viewer.id:
            continue
        relationship_points[author] += {
            view: 0.2, reaction: 1.0, reply: 2.0
        }[event.type]

    relationship_depth[author] = clamp(
        1 - exp(-relationship_points[author] / 10)
    )

    history = 5 most recent distinct posts where viewer reacted or replied

    ranked = []
    for post in candidates:
        compatible_similarities = []
        candidate_vector = parse_valid_vector384(post.embedding)

        for history_post in history:
            if models match and both vectors are valid:
                cosine = dot(a, b) / (magnitude(a) * magnitude(b))
                compatible_similarities.append(clamp((cosine + 1) / 2))

        semantic = max(compatible_similarities) or 0.5
        relationship = relationship_depth[post.author_id] or 0
        authenticity = clamp(post.authenticity_score)
        freshness = clamp(exp(-max(age_hours(post), 0) / 72))

        final = clamp(
            0.35 * relationship
          + 0.30 * semantic
          + 0.20 * authenticity
          + 0.15 * freshness
        )
        ranked.append(post with component scores and final)

    stable_sort(ranked, final DESC, created_at DESC, id DESC)
    return page_slice(ranked, 20) with pagination metadata
```

## 11. Natural-language semantic search

1. Mobile trims the query for activation, debounces for 400 ms, and cancels/ignores stale requests.
2. Laravel trims again and validates a required nonblank string of 2–200 characters.
3. `SearchQueryParser` recognizes exactly the first standalone `today`, `yesterday`, or `last week` phrase. The phrase remains in the text sent for embedding.
4. Date interpretation uses Laravel's configured timezone:
   - `today`: start of the current calendar day through now;
   - `yesterday`: the complete previous calendar day;
   - `last week`: the rolling previous seven days through now, inclusive.
5. Laravel embeds the processed query through the existing strict client.
6. PostgreSQL filters `created_at` and exact `embedding_model` compatibility before ordering by cosine distance.
7. Results are ordered by vector distance, then `created_at DESC`, then `id DESC`, and limited to 10.
8. Laravel returns normalized similarity, post/author fields, and interpreted filter metadata. It never returns embeddings or raw distance.

Keyword matching is not part of primary ranking. Posts with incompatible model identifiers are intentionally ignored.

## 12. React Native architecture

```text
App
└── SafeAreaProvider
    └── FeedScreen
        ├── automatic Maya login / memory-only token
        ├── SearchBar
        └── FlatList
            ├── PostCard
            ├── StateView
            ├── feed pagination footer
            └── pull-to-refresh

src/api/          typed login/feed/search/interaction client modules
src/hooks/        useFeed and useSearch state/concurrency logic
src/components/   PostCard, SearchBar, StateView
src/screens/      screen orchestration only
src/types/        exact Laravel response contracts
src/theme/        restrained dark design tokens
```

`useFeed` owns first-page loading, refresh, deduplicated pagination, request cancellation, pagination retry, and retained feed pages while searching. `useSearch` owns the 400 ms debounce, `AbortController`, response sequencing, empty/error/retry states, and top-10 inline results. Search mode disables pagination and pull-to-refresh; clearing search reveals the existing feed pages.

Reaction presses are guarded against duplicate in-flight and successful repeats. The UI waits for the server before marking a reaction, so no rollback path is needed. `PostCard` computes relative time locally and never expects embedding fields. `react-native-safe-area-context` protects the Android status-bar and bottom inset while preserving the dark theme.

## 13. SQL challenge

`sql/queries.sql` contains all four raw PostgreSQL answers with deterministic tie-breakers:

- D1: top 10 interaction actors in the rolling last seven days;
- D2: recent posts ordered by a bound viewer's author interaction frequency;
- D3: strictly more than 100 views and exactly zero reactions;
- D4: strictly more than 20 posts in the rolling last 24 hours.

Temporary PostgreSQL fixtures validated 100/101 views, zero/one reaction, and 20/21 posts. Recommended time-first indexes are documented but not applied without representative query-plan evidence.

## 14. Verification strategy and audited results

| Area | Command/evidence | Final result |
|---|---|---|
| Laravel behavior | `php artisan test` | 49 tests, 166 assertions passed against PostgreSQL/pgvector |
| PHP style | `vendor/bin/pint --test` | Passed |
| Routes | `php artisan route:list --path=api -v` | Six expected routes; Sanctum/throttle middleware confirmed |
| FastAPI | `.venv/bin/pytest` | 6 tests passed using mock plus a stubbed real-driver metadata contract |
| Python lint | `.venv/bin/ruff check app tests` | Passed |
| Python types | `.venv/bin/mypy app tests` | Passed, 7 source files |
| Python environment | `.venv/bin/pip check` | No broken requirements |
| Mobile types | `npx tsc --noEmit` | Passed |
| Mobile lint | `npm run lint` | Passed |
| Android bundle | `CI=1 npx expo export --platform android ...` | Passed; 600 modules, 1.5 MB Hermes bundle |
| Compose | `docker compose config` | Passed |
| Composer manifest | `composer validate --strict` | Passed |
| SQL boundaries | Transaction-local temporary fixtures through PDO | D1–D4 assertions passed and rolled back |

The first sandboxed Laravel test run could not access localhost PostgreSQL; the approved local-database rerun passed. The Expo app was not opened on an emulator, physical device, or browser during implementation or final audit, so runtime/device behavior is not claimed manually verified.

## 15. AI-assisted workflow

OpenAI Codex was used as the agentic implementation partner to read the assignment, produce and reduce the MVP plan, scaffold the three applications, implement each phase, generate focused tests, diagnose failures, correct metadata and framework-version issues, write SQL, and perform this final source/secret/setup/claim audit.

AI output was not accepted as evidence by itself. Claims in this document are tied to inspected source, route output, database-backed Laravel tests, Python tests/static checks, mobile type/lint/export checks, or the recorded SQL fixture. Corrections included the mock model metadata mismatch, React 19 lint patterns, Expo status/safe-area compatibility, SQL boundary validation, stale route documentation, and setup defaults. The chronological record is in `docs/AI_USAGE.md`.

## 16. Trade-offs and assumptions

- **Synchronous embeddings:** simple failure consistency, but post/search latency and availability depend on FastAPI.
- **On-request ranking:** avoids profile/relationship tables, queues, and invalidation, but repeats aggregation and PHP scoring for every feed request.
- **Bounded candidates:** the newest 200 posts from 30 days keep PHP ranking predictable but can omit an older or lower-recency candidate before personalized scoring.
- **Five-post max similarity:** cheap and responsive to recent interests, but narrow and vulnerable to topic overfitting.
- **Authenticity proxy:** transparent and deterministic, but not a reliable measure of authenticity and does not inspect images.
- **Page pagination:** easy for the mobile client, but score decay/new interactions can shift items between requests.
- **Visibility:** the brief defines no privacy/follow rules, so every authenticated user can see every recent post.
- **Interaction events:** duplicates are retained; there is no deduplication, rate policy, or abuse model beyond mobile in-flight guards.
- **Temporal language:** only three exact English phrases are recognized; `last week` means a rolling seven days.
- **Model compatibility:** exact `embedding_model` equality is required. Seed fixtures use `seed-fixture-v1`, so mock-driver search ignores seeded posts until a compatible post is created through the API.

## 17. Known limitations

- The real sentence-transformer package/model was not installed and loaded in the verified environment.
- Mock vectors validate integration but do not provide meaningful semantic ranking/search quality.
- The mobile application has no automated tests and was not manually exercised on a device/emulator/web browser.
- A demo video has not been added; the assignment treats it as mandatory.
- There is no post composer in mobile; compatible search demo data must be created through the API.
- No production authentication UI, logout route, secure token persistence, refresh, registration, or password recovery exists.
- No image upload, image authenticity analysis, moderation, access control, follow graph, replies UI, notifications, observability, deployment configuration, queues, or caches exist.
- HNSW performance and recall were not benchmarked on representative data.
- npm reported 10 moderate dependency advisories during installation; they were not automatically force-fixed because that could introduce unreviewed breaking changes.
- The assignment's private-repository delivery and founder communication are external submission steps and cannot be verified from this workspace.

## 18. Future improvements

1. Verify the real sentence-transformer in a pinned CPU production image, re-embed all posts under one versioned model, and measure relevance with a labelled evaluation set.
2. Move post embedding to a durable job/outbox workflow with explicit pending/failed states; keep query embeddings low-latency and add timeouts/circuit breaking.
3. Add cursor pagination, cached viewer relationship/interest profiles, candidate retrieval by both recency and semantic relevance, and diversity/exploration controls.
4. Add privacy/follow visibility rules, interaction idempotency/rate limiting, moderation, and abuse detection.
5. Replace the authenticity proxy with ethically reviewed, explainable product signals and user research; do not infer truthfulness from appearance.
6. Add production auth UX and secure token storage, mobile component/hook tests, end-to-end API/device tests, accessibility review, and real Android/iOS verification.
7. Benchmark pgvector index plans/recall and add the documented reporting indexes only when `EXPLAIN` justifies them.
8. Add structured logging, metrics, tracing, backups, CI, deployment manifests, and rollback procedures.

## 19. Final requirement matrix

| Requirement | Implementation file | Verification | Status |
|---|---|---|---|
| Architecture diagram | `docs/TSD.md` §2 | Documentation audit | Complete |
| Database schema, relationships, indexes | `backend/database/migrations/*`, `docs/TSD.md` §4 | Laravel schema tests and source audit | Complete |
| Vector database choice/rationale | `2026_07_13_110500_enable_vector_extension.php`, posts migration, §5 | PostgreSQL-backed tests | Complete |
| FastAPI embedding service | `embedding-service/app/*` | 6 pytest tests, Ruff, mypy | Mock verified; real model unverified |
| Laravel API design | `backend/routes/api.php`, controllers/requests/services | Route list and 49 Laravel tests | Complete |
| Sanctum token auth and two users | login controller, `UserSeeder.php`, token migration | Auth/schema/seeder tests | Complete |
| `POST /api/posts` with stored embedding | post controller, embedding client, posts migration | Feature tests including rollback/redaction | Complete |
| `GET /api/feed`, 20/page | feed controller/service/ranker | Feed feature/unit tests | Complete |
| Exact ranking formula | `FeedRanker.php` | Exact-weight unit test | Complete |
| No global-popularity ranking | `RelationshipService.php`, `FeedService.php` | Isolation feature test | Complete |
| `GET /api/search`, semantic top 10 | search controller/service/parser | Search feature tests and prior live mock request | Complete with mock limitation |
| `POST /api/interactions` | interaction controller/request | Auth/ownership/validation tests | Complete |
| At least three critical backend tests | `backend/tests/Feature`, `backend/tests/Unit` | 49 tests, 166 assertions | Complete |
| Feed screen fetch/pagination | `mobile/src/hooks/useFeed.ts`, `FeedScreen.tsx` | Type, lint, Android export | Implemented; not device verified |
| Post card required fields/reaction | `mobile/src/components/PostCard.tsx` | Source audit and Android export | Implemented; not device verified |
| Infinite scroll and inline search | `useFeed.ts`, `useSearch.ts`, `FeedScreen.tsx` | Source audit, type/lint/export | Implemented; not device verified |
| Loading, empty and error states | `StateView.tsx`, `FeedScreen.tsx` | Source audit, type/lint/export | Implemented; not device verified |
| Intentional mobile styling | `mobile/src/theme/index.ts`, components | Source audit and Android export | Implemented; not device verified |
| SQL D1–D4 | `sql/queries.sql` | PostgreSQL temporary boundary fixtures | Complete |
| AI agentic tool evidence | `docs/AI_USAGE.md`, §15 | Chronological command/correction audit | Complete |
| Trade-offs and assumptions | §§16–17 | Documentation audit | Complete |
| README setup and environment guidance | `README.md`, `.env.example` files | Compose/manifests/source audit | Complete |
| Explanation video | README placeholder | No video URL or file present | **Incomplete — required before submission** |
| Private repository/link submission | External action | Not verifiable locally | **Incomplete/external** |
