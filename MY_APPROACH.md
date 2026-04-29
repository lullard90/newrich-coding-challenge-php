# My Approach

This is less of a formal doc and more of a walkthrough of the decisions I made and why. I'll go file by file through the parts that actually matter.

---

## The backend split: why two containers?

The challenge gives you a snippet where everything is crammed into one class — HTTP, filtering, logging, business logic. The obvious first move is to split that up.

I ended up with two Docker services:

- `api` (internal only) — a dead simple data source. Returns the raw JSON array, nothing else.
- `app` (port 8000, public) — the application layer. This is what the frontend actually talks to.

The reason for the split is that I wanted `ApiClient` to be in the actual request path — not just referenced in tests. If the class exists but nothing real ever uses it, it's not really "implemented", it's just scaffolding. Making `app` call `api` via HTTP means every request from the UI proves the refactor works end to end.

`api/index.php` intentionally has no filtering or sorting logic. It's a data source, not an application. The moment you start putting business logic in there you've blurred the boundary again.

---

## `src/ApiClient.php` — transport only

This is the direct refactor of the original `ApiFetcher`. The original mixed curl, JSON decoding, filtering, and logging all in one method. I pulled out just the transport concern.

A few specific choices worth calling out:

**Throws instead of returning empty array.** The original snippet caught errors, logged them, and returned `[]`. That swallows failures silently — the caller has no idea if it got no results because the API returned none, or because the request blew up. Throwing `RuntimeException` puts the caller in control, which is what `public/index.php` takes advantage of when it returns a `502`.

**`=== false` not `!$response`.** The original used `if (!$response)`. That would treat a valid empty response body as a failure. curl returns `false` on error specifically, so that's the right check.

**`http_build_query` with `array_filter`.** Strips empty strings so you don't end up with `?search=&filter=all` in the URL when no search term is provided. Small thing but it keeps requests clean.

---

## `src/ItemCollection.php` — business logic

This is where all the actual logic lives. It's a value object — every method returns a new instance rather than mutating the existing one:

```php
public function filterByStatus(string $filter): self
{
    // ...
    return new self($filtered);
}
```

The reason I care about immutability here is testability. When every method produces a fresh instance, you can test each step in isolation without worrying about one test polluting state for the next. It also makes chaining feel natural:

```php
(new ItemCollection($raw))
    ->filterByStatus($filter)
    ->search($search)
    ->sortBy($sort, $direction)
    ->toArray();
```

You can read that top to bottom and understand what it does without jumping around.

The `activeNames()` method is a direct port of what the original snippet was doing — filters to active items and returns their names uppercased. I kept it because it's the thing the challenge specifically asked to replicate, and it documents intent clearly.

One thing I'd change with more time: introduce a typed `Item` class instead of raw associative arrays. Right now the PHPDoc comments are doing the work that a proper value object would handle through the type system.

---

## `public/index.php` — the glue

This file is intentionally thin. It reads `$_GET`, validates the sort field against an allowlist (you never plug user input directly into sort logic), then hands everything to `ItemCollection` and echoes the result.

The input sanitisation lives here rather than in `ItemCollection` because this is the HTTP boundary — it's the right place to distrust input. `ItemCollection` can then assume it's getting reasonable values.

---

## The React frontend (`ui/src/App.jsx`)

I kept it as a single file. For a dataset this small with this few controls, splitting into multiple component files would just be moving code around for the sake of it.

All filtering and sorting is server-side. Every time a control changes, a new request goes out. The `useEffect` dependency array drives this:

```js
}, [filter, sortField, direction, search]);
```

React re-runs the effect whenever any of those change. `AbortController` cancels in-flight requests when state changes before the previous fetch completes — without that you get race conditions where a slow request resolves after a faster one and overwrites the correct results.

The `VITE_API_BASE_URL` env variable lets you override the API URL at build time. In dev, Vite's proxy handles `/api` → `localhost:8000`. In a real deployment you'd set the env var and skip the proxy entirely.

One thing I'd add with more time: debouncing the search input. Right now every keystroke fires a request. 200ms debounce would fix that without changing anything else.

---

## What I'd do differently

- Swap raw curl for Guzzle — better retry support, cleaner interface, easier to mock in tests
- Add a typed `Item` value object to replace associative arrays throughout
- Debounce the search input on the frontend
- Add URL state so you can share or bookmark a filtered view
- Add pagination — the dataset is hardcoded and tiny, but a real implementation would need it
