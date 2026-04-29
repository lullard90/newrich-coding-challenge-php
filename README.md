# PHP + React Coding Challenge

A full-stack solution: a PHP API backend with filtering/sorting, and a React frontend that consumes it.

---

## How to Run

### 1. Start the backend

Requires Docker.

```bash
docker compose up -d
```

This starts two containers:

| Container | Role | Exposed |
|---|---|---|
| `coding-challenge-api` | Raw data source (`api/index.php`) | Internal only |
| `coding-challenge-app` | Application layer (`public/index.php`) | `localhost:8000` |

The public API endpoint will be available at `http://localhost:8000`.

### 2. Install PHP dependencies

Requires PHP 8.2+ and Composer.

```bash
composer install
```

### 3. Run PHP tests

```bash
composer test
```

To also run linting and static analysis:

```bash
composer check
```

### 4. Start the frontend

Requires Node.js 18+.

```bash
cd ui
npm install
npm run dev
```

The UI will be available at `http://localhost:3000`.

The Vite dev server proxies `/api` requests to `http://localhost:8000` (the application layer), so the Docker containers must be running first.

---

## API Reference

`GET http://localhost:8000`

| Parameter   | Values                    | Default  | Description                  |
|-------------|---------------------------|----------|------------------------------|
| `filter`    | `all`, `active`, `inactive` | `all`  | Filter by active status      |
| `sort`      | `name`, `active`          | `name`   | Column to sort by            |
| `direction` | `asc`, `desc`             | `asc`    | Sort direction               |
| `search`    | any string                | (empty)  | Case-insensitive name search |

---

## Assumptions

- The dataset is small enough that server-side filtering and sorting is fine — no pagination needed within the scope of this challenge.
- "Active" is a boolean field; sorting by it puts active items first when ascending.
- The frontend always delegates filtering and sorting to the API rather than doing it client-side, which keeps the UI stateless and the API the single source of truth.

---

## Design Decisions

**Two-layer backend architecture** — the backend is split into two layers with a clear boundary between them:

- `api/index.php` is a dumb data source. It returns the raw dataset as JSON and has no filtering or sorting logic. It is internal to Docker and never exposed to the host.
- `public/index.php` is the application layer. It uses `ApiClient` to fetch the raw data from the internal source, then passes it through `ItemCollection` to apply filtering, sorting, and searching before returning the response. This is the only endpoint the frontend calls.

This means every real request from the UI exercises `ApiClient` and `ItemCollection` — the classes introduced in the refactor are not just tested in isolation, they are in the live request path.

**`ItemCollection` as a pure value object** — every method returns a new instance rather than mutating the current one. This makes the logic trivial to test in isolation and enables clean chaining: `(new ItemCollection($raw))->filterByStatus($filter)->search($search)->sortBy($sort, $direction)->toArray()`.

**`ApiClient` handles only transport** — it owns the curl logic, URL building, and error handling. It has no knowledge of filtering or sorting. Separating transport from business logic means both can be tested and changed independently.

**Server-side filtering/sorting** — query parameters are forwarded to the application layer so the frontend holds no dataset state. The API is also useful independently of the UI.

**React + Vite** — Vite starts instantly and requires zero configuration for a project of this size. No CRA, no Next.js overhead.

**CSS Modules** — scoped styles without a runtime dependency. The design is clean and minimal on purpose.

**No state management library** — `useState` + `useEffect` is sufficient here. Adding Redux or Zustand would be premature.

---

## Trade-offs

- **No debounce on the search input** — every keystroke fires an API request. With a real backend this would need a short debounce (200–300 ms).
- **Integration tests are skipped by default** — the `ApiClientTest` integration tests require the Docker containers to be running. They are gated behind `RUN_INTEGRATION_TESTS=true` to keep `composer test` fast in CI.
- **No pagination** — the dataset is hardcoded and small. A real implementation would add cursor- or offset-based pagination.
- **Error handling is minimal** — the UI surfaces the HTTP error message but doesn't retry. A production app would add retries with exponential backoff.
- **Hand-rolled fetch logic** — with more time I'd use TanStack Query for the data layer. It handles caching, request deduplication, background refetching, retries, and stale-while-revalidate out of the box, which would replace most of the manual `useEffect` + `AbortController` + loading/error state plumbing in `App.jsx`.
