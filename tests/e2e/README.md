# E2E tests (Playwright)

GUI tests for the booking flow, admin panel, and booking-window/validation
fixes. The examples below use Sail; Playwright requires an already-running
app server and does not start it. The app must use `APP_ENV=local` for the
E2E login route, a persistent database shared with the seeder, and persistent
sessions. Never expose a local environment publicly: `/e2e-login` bypasses OAuth.

The scenarios are written in Gherkin: one `.feature` file per area under
`guest/`, `user/` and `admin/`, with every step implemented once in
`steps.ts`. [playwright-bdd](https://vitalets.github.io/playwright-bdd/)'s
`bddgen` turns them into ordinary Playwright tests in `.features-gen/`
(git-ignored), and Playwright runs those — so `bddgen` has to run before
`playwright test` (the npm scripts do both).

## One-time setup per environment

The Sail runtime sets `PLAYWRIGHT_BROWSERS_PATH=0`, so Playwright installs
browser binaries under its package in `node_modules`, rather than the mounted
`sail-playwright-browsers` cache volume. Install the browser and OS dependencies
in a fresh environment and reinstall the browser after replacing `node_modules`:

```bash
docker compose exec laravel.test npx playwright install --with-deps chromium
```

## Before every run

**Use a disposable development database.** The seeder deletes every room named
`E2E Test Room` and its associated events, seats, and bookings before recreating
fixtures. `npm run test:e2e` runs it automatically, including on repeated runs.

Seed fixtures with `docker compose exec laravel.test php artisan e2e:seed`.
This also creates the `e2e-admin`/
`e2e-user` accounts that the committed `/e2e-login` route (routes/web.php,
local-only) logs into — the route itself only looks them up, no manual
paste-in step needed. The UI script and direct `npx playwright test` commands
do not seed automatically.

## Running

```bash
docker compose exec laravel.test npm run test:e2e        # headless, all specs
docker compose exec laravel.test php artisan e2e:seed    # needed before UI mode
docker compose exec laravel.test npm run test:e2e:ui     # interactive UI mode

# A single feature (the filter matches the generated test file's path):
docker compose exec laravel.test sh -c 'npx bddgen && npx playwright test user/booking-window'

# Only one project (guest / user / admin):
docker compose exec laravel.test sh -c 'npx bddgen && npx playwright test --project=admin'
```

Those two don't seed — run `php artisan e2e:seed` first. Scenarios run in a
fixed order (guest, user, admin; features alphabetically, scenarios top to
bottom). Some admin features book seats the user features only select, so a
full, freshly seeded run is the reliable one; a partial run or a second run
without re-seeding can fail on seats that are already booked. Avoid introducing
new order-dependent scenarios.

## Writing scenarios

Reuse the existing step phrases where possible (`npx bddgen export` lists
them); add a step to `steps.ts` only for a genuinely new action or check.
`<unique>` inside a quoted name (`"E2E CRUD Create <unique>"`) is replaced by
a per-run suffix so admin CRUD scenarios never collide with leftovers of
earlier runs. `I will accept/dismiss the next browser prompt` must come right
before the step that triggers a native `confirm()`/`alert()`.

`workers: 1` is hardcoded in `playwright.config.ts` (even locally) - every
"user" scenario shares ONE `e2e-user` session/cookie (same for "admin" and
`e2e-admin`), and Laravel's session-flash data is read-and-cleared per
request, so concurrent requests under the same session ID can silently drop
each other's flash message. Don't remove/raise it without re-verifying that
isn't still true.

On a slow machine, running the whole suite can take a minute or two - prefer
scoping to a single feature/project while iterating on one scenario (see above).

## Fixtures

`app/Console/Commands/SeedE2EData.php` creates a 10-seat room and separate
events for booking, import, export, sold-out, not-yet-open, ended, and
reservation-closed scenarios. Scenarios share the same user account and some
seats; see the seeder and features before adding cases.
Ended and reservation-closed events aren't listed on `/events`; their IDs can
be found via `/admin/events` when testing direct URLs.

