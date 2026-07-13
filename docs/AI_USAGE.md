# AI Usage Log

This log records actual assistance and verification. Planned work is not presented as completed work.

| Date | Tool | Purpose | Result used | Human/command verification |
|---|---|---|---|---|
| 2026-07-13 | OpenAI Codex | Read the full assignment and draft the first implementation plan. | Initial `PLAN.md` covering the deliverables and architecture. | Assignment was read from disk; headings and Markdown fences were checked. |
| 2026-07-13 | OpenAI Codex | Review the plan and reduce it to an eight-hour working MVP. | Removed persisted relationship/interest tables, limited date parsing, prioritized Laravel tests, and simplified mobile auth. | Re-read the current plan before editing and checked the requested constraints against the revised content. |
| 2026-07-13 | OpenAI Codex | Scaffold Laravel, FastAPI, Expo TypeScript, documentation, SQL placeholder, and pgvector Compose configuration. | Project shells and required root files were created. | Generated manifests and file structure were inspected. No service was claimed working or run end to end. |
| 2026-07-13 | OpenAI Codex | Implement only Phase 1 of the Laravel backend foundation. | Installed Sanctum; added the four-table schema, Eloquent relationships, deterministic seed data, login, protected health endpoint, and foundation tests. | Ran Composer installation, fresh PostgreSQL migrations with seeders, route listing, formatting, and the Laravel tests. Six tests passed after database access was granted. |
| 2026-07-13 | OpenAI Codex | Implement only Phase 2 embedding and post creation. | Added FastAPI drivers/schemas/routes, Laravel embedding validation, the documented authenticity proxy, protected post creation, and critical tests. | Mock FastAPI tests passed; Laravel HTTP was mocked; PHP/Python lint and type checks passed. The real model was not claimed verified. |
| 2026-07-13 | OpenAI Codex | Implement only Phase 3 interactions and personalized feed ranking. | Added protected interaction/feed endpoints, viewer-only relationship and semantic scoring, safe pgvector parsing, deterministic ranking/pagination, and critical Laravel tests. | Fresh migrations/seeders, 33 Laravel tests with 113 assertions, Pint, and the API route listing passed. No Python, search, mobile, SQL, package, or schema work was added. |
| 2026-07-13 | OpenAI Codex | Implement only Phase 4 semantic search. | Added protected pgvector search, exact temporal phrase parsing, compatible-model filtering, normalized results, and critical Laravel tests. | Fresh migrations/seeders, 49 Laravel tests with 166 assertions, Pint, route listing, and a live Laravel-to-FastAPI-mock curl search passed. No feed, Python, package, schema, mobile, or SQL challenge changes were made. |
| 2026-07-13 | OpenAI Codex | Implement only Phase 5 Expo Feed screen. | Replaced the blank Expo screen with typed API modules, feed/search hooks, reusable UI components, automatic demo auth, interactions, and a deliberate dark Feed screen. | Strict TypeScript, Expo lint, and an Android Expo export passed. The application was not opened on a device, emulator, or browser. No backend, FastAPI, schema, ranking, search, or SQL file changed. |
| 2026-07-13 | OpenAI Codex | Implement only Phase 6 PostgreSQL challenge queries. | Added D1–D4 with schema-aligned joins, rolling time windows, strict thresholds, deterministic ordering, a bound D2 user parameter, and index recommendations. | Executed all four exact statements through Laravel's PDO connection against transaction-local temporary fixtures; the transaction was rolled back after all requested boundary assertions passed. |
| 2026-07-13 | OpenAI Codex | Complete final submission documentation and repository audit. | Replaced the TSD scaffold, rewrote setup/submission guidance, added the final requirement matrix, corrected stale plan/routes/model setup claims, and hardened nested `.env` ignores. | Re-read all project-owned implementation files and ran the complete Laravel, Python, mobile, Compose, manifest, route, and Android export checks listed below. |

## Scaffold command outcomes

### Succeeded

- `env npm_config_cache=/home/kundan/Guisedup/.cache/npm npx --yes degit laravel/laravel backend` (approved network rerun): downloaded the Laravel skeleton.
- `env npm_config_cache=/home/kundan/Guisedup/.cache/npm npx --yes create-expo-app@latest mobile --template blank-typescript --yes` (approved network rerun): generated Expo TypeScript and installed npm dependencies.
- `python3 -m venv embedding-service/.venv`: created a repository-local Python environment.
- `env PIP_CACHE_DIR=/home/kundan/Guisedup/.cache/pip embedding-service/.venv/bin/pip install fastapi uvicorn` (approved network rerun): installed FastAPI and Uvicorn.
- `mv mobile/.git .cache/mobile-generated-git`: removed the generator's nested Git boundary while retaining its metadata in the ignored repository-local cache.
- `docker compose config`: parsed and rendered the pgvector PostgreSQL Compose configuration without starting a container.
- `PYTHONPATH=embedding-service embedding-service/.venv/bin/python -c "from app.main import app; print(app.title)"`: verified that the FastAPI scaffold imports.
- `mobile/node_modules/.bin/tsc --noEmit -p mobile/tsconfig.json`: type-checked the generated Expo scaffold.
- The final path/headings/structure check confirmed all requested scaffold paths and all 17 plan sections.

### Failed or blocked

- `docker info --format '{{.ServerVersion}}'`: Docker socket permission denied both in the sandbox and after the approval attempt.
- The first sandboxed Laravel `npx degit` attempt failed with npm `EAI_AGAIN`; the approved network rerun succeeded.
- The first sandboxed Expo generator attempt failed with npm `EAI_AGAIN`; the approved network rerun succeeded.
- The first sandboxed FastAPI/Uvicorn installation failed because package index DNS/network access was unavailable; the approved network rerun succeeded.
- Composer installation was not attempted because neither PHP nor Composer is installed and Docker access is unavailable.
- Expo's generated `npm install` reported 10 moderate-severity audit findings. No automatic audit fix was run because that could make unreviewed dependency changes.

## Verification boundary

During the initial scaffold pass, files and manifests were inspected, Docker Compose was not executed, Laravel dependencies were not yet installed, and no service was started. The later Phase 1 verification below supersedes that earlier Laravel dependency status.

## Phase 1 backend verification

- `composer install` completed from the lock file; a final offline install confirmed the installed dependency set.
- The first sandboxed `composer require laravel/sanctum` could not resolve Packagist. The approved network rerun installed Sanctum 4.3.2 successfully with no reported security advisories.
- `php artisan migrate:fresh --seed` could not reach host PostgreSQL from the sandbox. The approved local-database run succeeded, and it was run again after tests to restore final seed data.
- `php artisan route:list` succeeded. The focused verbose listing confirmed `auth:sanctum` on `GET /api/health` and throttling on `POST /api/login`.
- The sandboxed test run could not reach host PostgreSQL. The final approved run passed all 6 tests and 25 assertions.
- Final verification reported 2 users, 10 posts, 20 interactions, and the `vector` PostgreSQL extension.
- The initial explicitly broad Pint check included ignored generated files in `bootstrap/cache`; the normal project-scoped `vendor/bin/pint --test` passed.

## Phase 2 embedding and post verification

- The first sandboxed Python dependency request could not reach the package index. The approved rerun selected `sentence-transformers` 5.6.0 and a Python 3.14-compatible Torch build, but that build began downloading hundreds of megabytes of CUDA packages. The install was intentionally cancelled as disproportionate to this CPU MVP; the real package/model was therefore not loaded or verified.
- `pytest`, `httpx`, Ruff, and mypy were installed separately in the repository virtual environment. `requirements.txt` records the intended real sentence-transformer dependency as well as verified tooling versions.
- The first pytest collection failed because the project root was absent from pytest's import path; `pythonpath = ["."]` fixed collection.
- Both Starlette's synchronous TestClient and thread-offloaded embedding execution stalled under the current Python 3.14 runtime. Tests were changed to use HTTPX ASGI transport, and the MVP async route calls the already-loaded driver inline. Production CPU concurrency remains a documented follow-up.
- At Phase 2 completion, 5 FastAPI tests passed with the mock driver, covering health, blank input, exact dimensions, normalization, and determinism.
- Final Laravel result: 14 tests passed with 56 assertions, including authentication, validation, mocked upstream HTTP, exact persisted vector dimensions, hidden raw vectors, failure rollback behavior, metadata checks, and deterministic/clamped authenticity scoring.
- Final checks: Ruff passed, mypy passed for 7 Python source files, Laravel Pint passed, and the route list confirmed `POST /api/posts` is protected by `auth:sanctum`.
- Verified driver: `mock` only. It is deterministic and explicitly non-semantic. The real `sentence_transformer` driver is implemented but unverified in this environment.

## Phase 2 metadata correction

- Review found that the mock driver correctly reported `driver=mock` but incorrectly reused the real sentence-transformer model identifier.
- FastAPI now reports `model=mock-deterministic-v1` for the mock driver and preserves `model=sentence-transformers/all-MiniLM-L6-v2` for the real driver.
- Driver behavior and the 384-dimensional vectors were not changed. Tests now assert both driver/model metadata pairs, including a stubbed sentence-transformer metadata contract without claiming the real model loaded.
- After the metadata correction, the FastAPI suite passed 6 tests; Ruff and mypy also passed.

## Phase 3 interaction and feed verification

Codex generated:

- protected `POST /api/interactions` validation/storage and protected `GET /api/feed`;
- `RelationshipService`, `VectorSimilarity`, `FeedRanker`, and `FeedService`;
- viewer-only relationship aggregation, five-post distinct semantic history, compatible-model maximum cosine similarity, neutral `0.5` fallbacks, freshness decay, exact weighted ranking, stable sorting, and manual response shaping that omits vectors;
- feature and unit tests for all requested endpoint, isolation, scoring, fallback, pagination, and ordering cases; and
- Phase 3 README instructions and this evidence entry.

Corrections and design decisions:

- The older planning text described a larger history and averaged similarities. The Phase 3 requirement is treated as the current specification: at most five recent distinct reacted-to/replied-to posts and the maximum compatible similarity.
- The first full test run had 31 passing and 2 failing tests because JSON represents exact floating-point `0.0` and `1.0` as integer `0` and `1`. Those response assertions were corrected to compare numerically with a small tolerance; ranking behavior was unchanged.
- The first Pint check found one unused test-helper import. The import was removed and Pint was rerun successfully.
- The first sandboxed migration command could not connect to the local PostgreSQL port. The same command succeeded after approved local-database access; this was an execution sandbox boundary, not a migration defect.

Commands used for final verification:

- `php artisan migrate:fresh --seed` — passed; all five existing migrations and all three seeders completed. No migration or table was added in Phase 3.
- `php artisan test` — passed: 33 tests, 113 assertions.
- `vendor/bin/pint --test` — passed.
- `php artisan route:list --path=api` — passed and listed five API routes, including `POST /api/interactions` and `GET /api/feed`.

Verification scope: Laravel ranking tests use controlled 384-dimensional pgvector fixtures. Phase 3 did not change or rerun FastAPI code, did not verify the real sentence-transformer model, and did not implement semantic search, React Native, or SQL challenge queries.

## Phase 4 semantic search verification

Codex generated:

- protected `GET /api/search`, `SearchRequest`, and a thin `SearchController`;
- `SearchQueryParser`, `ParsedSearchQuery`, and `SearchService`;
- trimming and 2–200 character validation, existing `EmbeddingClient` reuse, SQL date/model filtering, pgvector cosine ordering, a 10-result limit, normalized similarity, and response shaping that excludes vectors and raw distance;
- tests for authentication, all query validation boundaries, limit and ordering, all three date filters, model isolation, upstream failures/contract validation, response redaction, normalization, and empty results; and
- README search behavior, temporal interpretation, incompatibility handling, and manual curl evidence.

Design choices and issues encountered:

- Temporal phrases remain inside the text sent for embedding. Date interpretation is separate Laravel logic: `today` is start-of-day through now, `yesterday` is the previous calendar day, and `last week` is the rolling previous seven days through now.
- Search similarity uses `(cosine + 1) / 2`, equivalently `1 - cosine_distance / 2`, so the API value is clamped to `[0,1]`. Keyword matching is not part of primary ordering.
- The implementation and first full test run passed without search-code failures. During manual verification, the live login initially returned `422` because `RefreshDatabase` had rebuilt the shared development database without seed records. `php artisan migrate:fresh --seed` restored the documented users, after which login and search succeeded.
- A sandboxed localhost curl was blocked by socket permissions. Approved localhost access confirmed an already-running FastAPI mock and Laravel server; no new Python package or service code was needed.

Commands used for verification:

- `php artisan migrate:fresh --seed` — passed before tests and again afterward to restore development seed data.
- `php artisan test` — passed: 49 tests, 166 assertions.
- `vendor/bin/pint --test` — passed.
- `php artisan route:list --path=api` — passed and listed six API routes, including `GET /api/search`.
- `curl -sS http://127.0.0.1:8001/health` — returned ready for `driver=mock`, `model=mock-deterministic-v1`, and 384 dimensions.
- `curl -sS -G http://127.0.0.1:8000/api/search -H "Authorization: Bearer $TOKEN" --data-urlencode 'q=train'` — returned HTTP 200 with the compatible manually created post, similarity `0.522024855017662`, and no embedding/distance fields.

Verification scope: the live check used the deterministic, explicitly non-semantic mock driver. It verifies the Laravel/FastAPI contract and PostgreSQL pgvector query path, not real semantic relevance. The real sentence-transformer remains unverified. Phase 4 intentionally excludes React Native and SQL challenge work.

## Phase 5 Expo Feed screen verification

Codex generated:

- exact TypeScript contracts for login, feed/ranking, pagination metadata, search metadata/results, interactions, and API/validation errors;
- an environment-driven authenticated fetch client and separate auth/feed/search/interaction API modules;
- `useFeed` with initial loading, 20-item page accumulation, duplicate request guards, pull-to-refresh, page-one replacement, deduplication, pagination failure/retry, and retained pages while searching;
- `useSearch` with a 400 ms debounce, `AbortController`, response sequencing, stale-result suppression, search-empty/error/retry states, and no search pagination;
- reusable `PostCard`, `SearchBar`, and `StateView` components plus a dark theme and a single `FeedScreen`;
- automatic Maya login with a memory-only token, server-confirmed reaction updates, duplicate in-flight reaction protection, relative time, optional image failure handling, clear-search restoration, and one shared `FlatList`; and
- `mobile/.env.example`, Android/LAN/Fedora manual setup documentation, and this usage evidence.

Corrections and issues encountered:

- `mobile/AGENTS.md` required the exact Expo SDK 57 documentation to be read first. The SDK 57 reference and Expo's official `EXPO_PUBLIC_*` environment guide were consulted before implementation.
- The first strict TypeScript run rejected the old `backgroundColor` prop on Expo SDK 57's `StatusBar`. The unsupported prop was removed; the screen background remains controlled by the app theme and Expo configuration.
- The first lint invocation could not write Expo telemetry state under the read-only home directory. An isolated temporary `HOME` fixed that environment boundary.
- Expo configured its recommended ESLint 9 and `eslint-config-expo` dependencies. The offline automatic install could not finish, so an approved `npm install` completed the lockfile and node modules. npm reported 10 moderate audit findings; no automatic audit fix was run because it could introduce unreviewed dependency changes.
- The first real lint pass identified four React 19 effect-pattern errors. State resets were moved out of synchronous effect bodies, image failure state was keyed by URL, and initialization/retry flows were adjusted. No lint suppression was added.

Commands and results:

- `npm install` — passed after installing the Expo-recommended lint dependencies; 236 packages were added.
- `npx tsc --noEmit` — initially found one SDK 57 prop mismatch; final run passed.
- `HOME=/tmp/guisedup-expo-home CI=1 npm run lint` — final run passed with no warnings or errors.
- `HOME=/tmp/guisedup-expo-home CI=1 npx expo export --platform android --output-dir /tmp/guisedup-expo-export` — passed; Metro bundled 591 modules and produced a 1.5 MB Android Hermes bundle.

Verification boundary: no emulator, physical device, or web browser was opened. Automatic login, live feed pagination, search interaction, pull-to-refresh, image loading, and reaction tapping were not manually exercised in the Expo runtime. The noninteractive checks establish type, lint, and Android bundle validity only. Phase 5 did not modify or rerun Laravel, PostgreSQL, FastAPI, feed ranking, semantic search, or SQL challenge code.

## Phase 6 SQL challenge verification

Codex generated:

- D1, ranking the ten users who performed the most interaction events during the rolling last seven days;
- D2, using a bound `:user_id` to aggregate that viewer's interaction frequency by post author, exclude self-interactions, and return those authors' posts from the rolling last 30 days;
- D3, using filtered PostgreSQL aggregates to require strictly more than 100 views and exactly zero reactions;
- D4, grouping posts from the rolling last 24 hours to identify users with strictly more than 20 posts; and
- comments describing the existing supporting indexes and two complementary time-first indexes to consider after production query-plan analysis.

Validation and corrections:

- The full assignment and all five existing migrations were read before editing. Queries use only the current `users`, `posts`, and `interactions` columns; no migration, ORM, backend business logic, or application code changed.
- A temporary fixture used shadowing PostgreSQL temporary tables inside a transaction. It executed the four statements read directly from `sql/queries.sql`, asserted their result sets, and rolled back in a `finally` block.
- Boundary fixtures confirmed that D3 excludes exactly 100 views, includes 101 views with no reactions, and excludes 101 views when one reaction exists. D4 excludes exactly 20 posts and includes 21 posts.
- Validation also confirmed D1's interaction-count ordering and D2's author-frequency ordering and self-interaction exclusion.
- The local `psql` command was unavailable, and Docker socket access remained denied after an approved attempt. Laravel's existing PDO PostgreSQL connection provided equivalent raw-SQL execution without using Eloquent or changing persistent data.

Commands and results:

- `psql --version` — unavailable in the execution environment.
- `docker compose ps` — blocked by Docker socket permissions, including after approval.
- `php /tmp/guisedup_phase6_validation.php` — passed with approved local PostgreSQL access: `Validated D1-D4 and all requested boundary cases.`

Assumptions: time windows are rolling and inclusive at their lower boundary; each stored interaction row is one event; D2 uses all recorded interactions to determine author frequency while applying the 30-day restriction only to returned posts; and D2 excludes self-interactions to remain consistent with the project's relationship-depth behavior.

## Final submission documentation and audit

Codex audited:

- the complete assignment, implementation plan, README, AI log, and previous TSD scaffold;
- all project-owned Laravel routes, controllers, requests, resources, models, services, migrations, seeders, configuration, and tests;
- all FastAPI application/configuration/test files;
- all Expo TypeScript API, type, component, hook, screen, theme, and application configuration files;
- the four raw SQL answers, Compose configuration, environment examples, manifests, and ignore rules; and
- route/model metadata references, stale scaffold claims, apparent secret patterns, and local `.env` placement without printing local secret values.

Corrections made:

- Replaced the 31-line TSD scaffold with the as-built architecture, exact schema/indexes, pgvector and FastAPI design, API/auth contracts, plain-English ranking, accurate pseudocode, search/mobile flows, verification, AI usage, trade-offs, assumptions, limitations, future work, and final requirement matrix.
- Rewrote the README with prerequisites, verified mock-first setup, environment ownership, start order, seeded credentials, exact six-route API summary, mobile networking, test commands, known limitations, and a clearly incomplete demo-video placeholder.
- Replaced Laravel's untouched framework marketing README with a short project-specific backend scope and links to the authoritative root documentation.
- Corrected the implementation plan's stale `/api/logout` and `/api/user` entries and its obsolete ten-vector averaging text; the implementation uses five recent distinct history posts and maximum compatible cosine similarity.
- Changed the documented default metadata to `driver=mock`, `model=mock-deterministic-v1`, while retaining the real driver as an explicitly unverified alternative.
- Added `embedding-service/requirements-mock.txt` so the verified mock path does not require the large sentence-transformer/Torch stack. The full `requirements.txt` includes it and adds the real dependency.
- Changed the root ignore rule from only `/.env` to `**/.env`; this covers the existing local `backend/.env` and `mobile/.env` while preserving `.env.example` files.
- The apparent-secret scan found development placeholders, seeded demo credentials, token field names, and local ignored `.env` files, but no apparent committed API token/private key in project-owned source. Git history/tracking status could not be inspected because the workspace's `.git` directory contains no repository metadata.
- Confirmed the mock and real metadata identifiers are consistent across FastAPI, Laravel tests/config examples, and documentation. No claim was added that the real model works.
- Confirmed all five required schema migrations are present and all four SQL challenge answers are implemented.

Final commands and results:

- `php artisan test` — the sandboxed attempt could not reach localhost PostgreSQL; the approved rerun passed 49 tests and 166 assertions.
- `vendor/bin/pint --test` — passed.
- `php artisan route:list --path=api -v` — passed; exactly six API routes were listed, with Sanctum on five protected routes and throttling on login.
- `.venv/bin/pytest` — passed: 6 tests.
- `.venv/bin/ruff check app tests` — passed.
- `.venv/bin/mypy app tests` — passed: no issues in 7 source files.
- `.venv/bin/pip check` — passed: no broken requirements.
- `npx tsc --noEmit` — passed.
- `npm run lint` — passed.
- `CI=1 npx expo export --platform android --output-dir /tmp/guisedup-final-android-export` — passed: 600 modules and a 1.5 MB Android Hermes bundle.
- `npm ls --depth=0` — passed and showed the expected Expo/React Native/TypeScript/lint/safe-area dependency set.
- `docker compose config` — passed.
- `composer validate --strict` — passed.

Final verification boundary and incomplete requirements:

- The real `sentence-transformers/all-MiniLM-L6-v2` package/model was not loaded. Only the deterministic, non-semantic mock and a stubbed real-driver metadata contract were tested.
- The Expo app was not opened on Android, iOS, or web. Device behavior and visual presentation remain unverified beyond TypeScript, lint, and Android export.
- The mandatory explanation video URL is still a placeholder.
- npm previously reported 10 moderate dependency advisories; no automatic force-fix was run because it could introduce unreviewed breaking changes.
- Creating/pushing the private repository and sending the final submission are external actions not verifiable from this workspace.
