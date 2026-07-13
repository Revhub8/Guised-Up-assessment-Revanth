# Guised Up Real Connections Feed — Working MVP Plan

This plan is based on `docs/ASSIGNMENT.md` and deliberately targets a working eight-hour submission. It separates required MVP work from optional follow-up work. Decisions not specified by the assignment are labelled as assumptions.

This file preserves the timeboxed implementation plan. The final as-built design,
verification results, and incomplete items are recorded in `docs/TSD.md` and
`README.md`; those documents take precedence where implementation refined the plan.

## MVP definition

The MVP is one authenticated Expo Feed screen backed by Laravel, PostgreSQL/pgvector, and a small FastAPI embedding service. It supports post creation through the API, interaction logging, a 20-item personalized feed, and top-10 semantic search. The database initially contains only `users`, `posts`, `interactions`, and Sanctum's `personal_access_tokens`.

The priority is a reproducible vertical slice with Laravel tests, SQL answers, documentation, and a demonstration video. Production auth UX, cached recommendation profiles, image analysis, and optional mobile tests are excluded until the core submission works.

## 1. Complete assignment deliverables

### Technical Solution Document

- `/docs/TSD.md` with an architecture diagram, database schema/relationships/indexes, pgvector choice, embedding design, API shapes, Sanctum strategy, ranking explanation and pseudocode, AI usage, assumptions, and trade-offs.

### Backend

- Laravel as the only client-facing API.
- `POST /api/posts`: create text plus optional image URL, generate and store an embedding.
- `GET /api/feed`: authenticated personalized results, paginated 20 per page.
- `GET /api/search?q=...`: natural-language vector search, top 10.
- `POST /api/interactions`: log `view`, `reply`, or `reaction`.
- Sanctum token authentication and at least two seeded users.
- Reproducible PostgreSQL/pgvector migrations.
- FastAPI used only to produce text embeddings.
- At least three critical Laravel unit or feature tests.

### Mobile

- One Expo React Native TypeScript Feed screen.
- Required card content: avatar placeholder, username, text, time ago, and reaction button.
- Infinite scrolling, inline search, and deliberate loading/empty/error states.

### SQL and submission

- `/sql/queries.sql` with D1 through D4 raw PostgreSQL queries.
- Clear root README, root `.env.example`, and setup instructions.
- Honest `/docs/AI_USAGE.md` evidence.
- Required explanation video.
- Private repository and private submission of its link plus the TSD link using the assignment's requested channel and subject.
- Disclose any unfinished work and keep the assessment confidential.

## 2. Recommended architecture

```text
Expo React Native (TypeScript)
          │ Bearer token
          ▼
Laravel API — auth, validation, business rules, ranking, pagination
      │ SQL                         │ internal HTTP
      ▼                             ▼
PostgreSQL + pgvector         FastAPI embedding service
4 application tables         text -> 384-number vector only
```

- React Native calls only Laravel.
- Laravel owns authentication, persistence, scoring, search orchestration, and API responses.
- FastAPI has no database credentials and performs no ranking or other product logic.
- PostgreSQL is the source of truth and pgvector keeps application filtering and vector similarity in one datastore.
- Post and query embedding calls are synchronous in the MVP. Queues are excluded.

Laravel implementation should remain small: thin controllers plus `EmbeddingClient`, `FeedRanker`, and `SearchService`. Relationship and interest values are calculated per feed request from recent rows rather than maintained in extra tables.

## 3. Project folder structure

```text
/
├── .env.example
├── README.md
├── PLAN.md
├── docker-compose.yml
├── docs/
│   ├── ASSIGNMENT.md
│   ├── TSD.md
│   └── AI_USAGE.md
├── backend/                    # Laravel application
│   ├── app/
│   ├── database/{migrations,seeders}/
│   ├── routes/api.php
│   └── tests/{Feature,Unit}/
├── embedding-service/          # minimal FastAPI application
│   ├── app/{__init__.py,main.py}
│   ├── tests/
│   └── requirements.txt
├── mobile/                     # Expo React Native TypeScript application
│   └── src/                    # added when Feed screen implementation starts
└── sql/queries.sql
```

Scaffolding creates only project shells and required documents/configuration. Feed business logic is a later implementation step.

## 4. Database tables, columns, relationships, and indexes

Use only the following four tables initially. IDs are PostgreSQL `bigint` identity keys and timestamps are `timestamptz`.

### `users`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `name` | varchar(120) | Display name |
| `username` | varchar(50) | Unique |
| `email` | varchar(255) | Unique |
| `password` | varchar(255) | Laravel password hash |
| `created_at`, `updated_at` | timestamptz | Timestamps |

Indexes: unique `username`; unique `email`.

### `posts`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `author_id` | bigint | FK to `users.id`, cascade delete |
| `text` | text | Required |
| `image_url` | text, nullable | Optional required API field |
| `authenticity_score` | real | Laravel-computed proxy, constrained to `[0,1]` |
| `embedding` | `vector(384)` | Text embedding |
| `embedding_model` | varchar(100) | Embedding model identifier |
| `created_at`, `updated_at` | timestamptz | Timestamps |

Indexes: `(created_at DESC, id DESC)`, `(author_id, created_at DESC)`, and HNSW `embedding vector_cosine_ops`.

### `interactions`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `user_id` | bigint | Actor FK to `users.id`, cascade delete |
| `post_id` | bigint | Target FK to `posts.id`, cascade delete |
| `type` | varchar/check | `view`, `reply`, or `reaction` |
| `created_at` | timestamptz | Event timestamp |

Indexes: `(user_id, created_at DESC)`, `(post_id, type, created_at DESC)`, and `(user_id, post_id, created_at DESC)`.

### `personal_access_tokens`

Use Laravel Sanctum's standard migration and indexes.

### Relationships

- A user has many posts and interactions.
- A post belongs to one author and has many interactions.
- An interaction belongs to one acting user and one target post.
- No `user_relationships` or `user_interest_profiles` table is created.
- Relationship depth is aggregated from `interactions` joined through `posts.author_id` for the authenticated viewer.
- A temporary semantic history is built in memory from at most five recent distinct posts the viewer reacted to or replied to. It is not persisted.

The migration enables `CREATE EXTENSION IF NOT EXISTS vector`. Seed data creates at least two test users and enough posts/interactions to demonstrate distinct feed order.

## 5. Laravel API endpoints

All product routes are protected by `auth:sanctum` except login.

| Method and route | MVP behavior |
|---|---|
| `POST /api/login` | Validate seeded credentials and issue a Sanctum personal access token. |
| `POST /api/posts` | Accept required `text` and optional `image_url`; request embedding; score authenticity proxy; store and return post. |
| `GET /api/feed?page=N` | Calculate viewer signals from existing tables, apply the exact formula, and return 20 results with pagination metadata. |
| `GET /api/search?q=...` | Embed the query, apply only supported date phrases, and return the 10 nearest visible posts. |
| `POST /api/interactions` | Validate `post_id` and `type`, insert one event, and return it. No aggregate-table updates. |

Important response behavior:

- Never return stored vectors.
- Use consistent JSON validation/errors.
- Sort feed by `final_score DESC, created_at DESC, id DESC`.
- Return score components during assessment development for explainability.
- If embedding fails, return `503` and do not save an unsearchable post.

## 6. Laravel Sanctum authentication flow

1. Seed at least two users with documented development-only credentials.
2. Call `/api/login`; Laravel verifies the password and returns a Sanctum token once.
3. Keep the development token in React component/module memory only.
4. Send `Authorization: Bearer <token>` on Laravel requests.
5. `auth:sanctum` determines the viewer; do not accept a client-provided viewer ID.
6. A `401` returns the app to its minimal development bootstrap state.

No production login screen, token refresh flow, or secure device persistence is planned. This is an explicit timebox choice. Tokens remain hashed in Sanctum's database table.

## 7. Python FastAPI embedding service design

- Internal `POST /embed` contract: `{ "text": "..." }` to `{ "embedding": [...], "dimensions": 384, "model": "..." }`.
- `GET /health` may report process readiness and configured model; it does not prove end-to-end service health.
- Recommended real model: `sentence-transformers/all-MiniLM-L6-v2`, producing 384-dimensional text vectors.
- Load the model once, normalize output, reject blank/oversized input, and never persist request text.
- Laravel checks model name and vector dimensions and uses a short timeout.
- If the model cannot be installed/downloaded, use only the assignment-permitted deterministic hash mock and label it clearly as non-semantic in configuration, README, TSD, and tests.

FastAPI performs embeddings only. It does not access PostgreSQL, parse dates, compute authenticity, build feeds, or authenticate application users.

## 8. PostgreSQL pgvector implementation

1. Docker Compose uses a PostgreSQL image with pgvector included.
2. A Laravel migration enables the `vector` extension and adds `vector(384)` to `posts`.
3. Create an HNSW cosine index on `posts.embedding`.
4. Search orders by cosine distance (`embedding <=> query_vector`) ascending and limits to 10.
5. Feed semantic similarity compares each candidate against compatible history vectors in Laravel.
6. Fetch at most the viewer's five most recent distinct reacted/replied-to post embeddings and use the maximum normalized cosine similarity; do not average vectors in PHP.
7. If no qualifying history exists, use semantic score `0.5`.
8. Store `embedding_model` so incompatible model versions are never compared silently.

Exact scans are acceptable for tiny fixtures. Index behavior should be verified later with representative data rather than claimed during scaffolding.

## 9. Feed ranking formula

Use this exact weighted sum:

```text
final_score =
    0.35 * relationship_depth
  + 0.30 * semantic_similarity
  + 0.20 * authenticity_score
  + 0.15 * freshness_score
```

Each component is clamped to `[0,1]`.

- **Relationship depth:** query the authenticated user's recent interactions, join target posts to their authors, and calculate a directed viewer-to-author score. Assumed event weights are reply `2.0`, reaction `1.0`, and view `0.2`, with saturation to `[0,1]`. These weights are configurable assumptions.
- **Semantic similarity:** the maximum normalized cosine similarity between a candidate post and up to five compatible, recently reacted-to/replied-to post embeddings. With no compatible history, use `0.5`.
- **Authenticity:** a deterministic, neutral-by-default Laravel proxy based only on available post text; it must be described as a heuristic, not reliable detection of genuine intent or image filtering.
- **Freshness:** configurable exponential time decay, initially `exp(-age_hours / 72)`.

```text
function feed(viewer, page):
    recentInteractions = query interactions for viewer
    relationshipByAuthor = aggregate recentInteractions by target post author

    interestPosts = 5 most recent distinct posts where viewer interaction is reaction/reply

    for candidate in recent posts:
        relationship = relationshipByAuthor[candidate.author] or 0
        semantic = maxCompatibleCosine01(candidate.embedding, interestPosts) or 0.5
        authenticity = clamp(candidate.authenticity_score)
        freshness = exp(-ageHours(candidate) / 72)
        final = 0.35*relationship + 0.30*semantic
              + 0.20*authenticity + 0.15*freshness

    return stable page of 20 by final DESC, created_at DESC, id DESC
```

Global totals for views, reactions, replies, likes, shares, or comments are never feed popularity signals. Only the current viewer's own interaction history may influence that viewer's relationship and temporary interest values. SQL challenge aggregates remain reporting queries isolated from feed ranking.

## 10. Natural-language search flow

1. Mobile debounces a nonblank query and calls Laravel.
2. Laravel authenticates and validates it.
3. Laravel recognizes only these date phrases:
   - `today`: current local calendar day.
   - `yesterday`: previous local calendar day.
   - `last week`: previous seven days, documented consistently in tests.
4. Laravel embeds the query through FastAPI.
5. PostgreSQL applies the interpreted `created_at` range, orders visible posts by pgvector cosine distance, and limits to 10.
6. Laravel returns posts, similarity, and the interpreted date filter.
7. Clearing search restores the existing paginated feed state.

No other date parsing or general LLM query interpretation is included.

## 11. React Native Feed screen structure

```text
FeedScreen
├── in-memory development token/bootstrap
├── SearchBar
└── FlatList
    ├── PostCard
    │   ├── avatar placeholder
    │   ├── username and time ago
    │   ├── post text and optional image
    │   └── reaction button
    ├── loading/empty/error state
    └── pagination spinner/retry
```

- Use TypeScript, `FlatList`, stable keys, guarded `onEndReached`, and separate feed/search state.
- Search results replace the list inline; clearing restores cached feed pages.
- Submit reaction events and prevent duplicate in-flight requests.
- Use a small intentional theme rather than default styles.
- Keep the token in memory. Do not build production authentication screens or secure persistence.

## 12. Testing strategy

Laravel automated tests are required and take priority:

1. Ranking unit test verifies the exact weights, cold-start semantic `0.5`, and exclusion of another user's/global engagement totals.
2. Post creation feature test mocks FastAPI, verifies validation/vector persistence, and verifies failure leaves no post.
3. Feed/interactions feature test verifies Sanctum protection, 20-per-page response, interaction logging, and different viewer histories producing different scores.
4. Search feature test verifies top-10 semantic ordering and only `today`, `yesterday`, and `last week` filters.

FastAPI contract tests are useful if time permits after the Laravel tests. React Native automated tests are optional and should be skipped unless all core backend, screen, SQL, documentation, and video work is complete. Manual mobile checks cover required fields, infinite scroll, inline search, reaction, and all visible states.

SQL fixtures should cover D1–D4 boundaries such as 100/101 views and 20/21 posts.

## 13. SQL challenge implementation plan

- **D1:** count interactions performed by each user during the last seven days; sort descending; limit 10.
- **D2:** count a given user's interactions grouped by target post author, join those authors' posts from the last 30 days, and order by interaction frequency then post recency.
- **D3:** conditional aggregates for more than 100 views and zero reactions; return the requested fields.
- **D4:** group posts from the last 24 hours by author and email; retain counts greater than 20.

Place readable PostgreSQL queries in `/sql/queries.sql`. Global aggregates used here are reporting outputs only and never enter feed scoring.

## 14. AI usage evidence plan

- Keep `/docs/AI_USAGE.md` chronological: date/phase, tool, purpose, result used, corrections, and verification.
- Record only actual usage. Codex has been used to review the assignment, plan the MVP, and scaffold the repository.
- Add later entries only after work occurs.
- Summarize evidence in TSD/README and explain it briefly in the video.
- Do not include credentials or confidential/private chat content.

## 15. Eight-hour development order

| Time | Outcome |
|---|---|
| 00:00–00:35 | Finalize plan/TSD and scaffold the three apps, documents, and Compose. |
| 00:35–01:20 | PostgreSQL/pgvector migrations, Sanctum, models, two-user seed, fixtures. |
| 01:20–02:05 | FastAPI embedding endpoint/client and post creation with failure handling. |
| 02:05–03:20 | Interaction logging, on-request relationship aggregation, temporary interest vector, feed scoring/pagination. |
| 03:20–03:55 | Semantic search plus only three date phrases. |
| 03:55–05:15 | Expo Feed screen, infinite scroll, search, reaction, and visible states. |
| 05:15–06:00 | Required Laravel tests and critical fixes. |
| 06:00–06:30 | Four SQL challenge queries and boundary checks. |
| 06:30–07:15 | End-to-end manual run, README/TSD/AI log, `.env.example`, clean setup check. |
| 07:15–08:00 | UI polish buffer, required explanation video, and submission preparation. |

Skip React Native automated tests, secure token storage, caches, and optional polish before cutting any required deliverable.

## 16. Trade-offs and assumptions

- On-request relationship aggregation and temporary interest vectors reduce schema/code but repeat work on every feed request; acceptable for the demo dataset.
- The five-post semantic history is a simple timebox assumption and may overrepresent recent topics.
- `all-MiniLM-L6-v2` is a practical model choice, not a claim that it is optimal.
- Synchronous embeddings simplify consistency but couple API latency to FastAPI.
- Authenticity cannot be established from text and an image URL. The MVP proxy remains neutral/conservative and makes no image-analysis claim.
- Offset/page pagination is easiest but can shift as scores decay or new interactions arrive.
- The brief gives no visibility/follow rules; the MVP assumes all authenticated users can see all posts.
- Repeated interaction handling and anti-abuse policy are unspecified; mobile suppresses accidental repeat requests in one session.
- “Last week” is assumed to mean the previous seven days rather than the previous calendar week; tests and API metadata will make this explicit.
- D1 is interpreted as interactions performed by users. D2 is interpreted as interaction with authors through their posts.

## 17. Features intentionally excluded from the MVP

- `user_relationships`, `user_interest_profiles`, and any other application tables.
- Production login/registration UI, password reset, social login, token refresh, and secure mobile token persistence.
- React Native automated tests unless all required work finishes early.
- Post composer screen, image upload, image analysis, filter detection, moderation, and image embeddings.
- Full replies/comments, reaction taxonomy/count UI, follows, notifications, profiles, likes, and shares.
- Global popularity/trending ranking of any kind.
- Date phrases other than `today`, `yesterday`, and `last week`.
- Queues, caches, event streaming, extra microservices, and dedicated vector infrastructure.
- Recommendation diversity/exploration, production anti-abuse, deployment infrastructure, and observability stacks.

## Requirement checklist

| Requirement | MVP mapping |
|---|---|
| Architecture diagram | Section 2 and `/docs/TSD.md` |
| Schema/relationships/indexes | Only four tables in Section 4 plus migrations |
| Vector choice and explanation | PostgreSQL pgvector, Section 8 |
| API shapes and auth | Sections 5–6 |
| Ranking plain English/pseudocode | Section 9 |
| Exact `0.35/0.30/0.20/0.15` weights | Section 9 plus required Laravel test |
| No global popularity signals | Explicit Section 9 invariant plus test |
| AI tool evidence | `/docs/AI_USAGE.md`, Section 14 |
| Trade-offs/assumptions | Section 16 |
| `POST /api/posts` plus embedding storage | Laravel -> FastAPI -> `posts.embedding` |
| `GET /api/feed`, personalized, 20/page | On-request viewer aggregates and pagination |
| `GET /api/search`, semantic top 10 | pgvector cosine search and limit 10 |
| Natural-language dates | Only today/yesterday/last week |
| `POST /api/interactions` | Insert into `interactions`; no aggregate table |
| Sanctum and two seed users | Standard token table/middleware/seeder |
| PostgreSQL migrations | Four-table schema and vector extension |
| Python only for embeddings | Internal FastAPI `/embed` |
| At least three backend tests | Four prioritized Laravel test groups |
| Feed screen required fields | `PostCard`, Section 11 |
| Infinite scroll and inline search | `FlatList` and separate state |
| Loading/empty/error states | Dedicated list states |
| Intentional UI | Small theme/token set |
| D1–D4 raw SQL | `/sql/queries.sql`, Section 13 |
| README and `.env.example` | Root scaffold and final setup pass |
| TSD submission | `/docs/TSD.md` |
| Required video | Final schedule block; must not be skipped |
| Private/confidential submission | Submission checklist in README/TSD |
| Partial work disclosed | README known-limitations section |
