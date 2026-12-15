# E2E tests (Playwright)

GUI tests for the booking flow, admin panel, and booking-window/validation
fixes. Run against the Sail dev container — nothing here manages the app
server itself.

The scenarios are written in Gherkin: one `.feature` file per area under
`guest/`, `user/` and `admin/`, with every step implemented once in
`steps.ts`. [playwright-bdd](https://vitalets.github.io/playwright-bdd/)'s
`bddgen` turns them into ordinary Playwright tests in `.features-gen/`
(git-ignored), and Playwright runs those — so `bddgen` has to run before
`playwright test` (the npm scripts do both).

## One-time setup per environment

Browser binaries + OS deps live in the container's filesystem, not the repo.
A named Docker volume (`sail-playwright-browsers`, see `docker-compose.yml`)
caches them across container restarts, but a fresh container/image (or CI)
needs this once:

```bash
docker compose exec laravel.test npm install
docker compose exec laravel.test npx playwright install --with-deps chromium
```

## Before every run

Seed deterministic fixtures: `docker compose exec laravel.test php artisan e2e:seed`
(also runs automatically via the `pretest:e2e` npm script, so running `npm run
test:e2e` directly is enough in practice). This also creates the `e2e-admin`/
`e2e-user` accounts that the committed `/e2e-login` route (routes/web.php,
local-only, independent from the separate manual `/dev-login` local-dev
shortcut) logs into — the route itself only looks them up, no manual
paste-in step needed.

## Running

```bash
docker compose exec laravel.test npm run test:e2e        # headless, all specs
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
without re-seeding can fail on seats that are already booked.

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

## What's covered

- `guest/login.feature` - unauthenticated smoke checks
- `admin/smoke.feature` - dashboard/events/rooms render for an admin session
- `admin/events-crud.feature`, `admin/rooms-crud.feature` - admin CRUD dialogs
- `admin/event-form-validation.feature` - starts_at/reservation_ends_at/booking_starts_at
  ordering validation on the event form, and that its errors render inline
- `admin/booking-parity.feature` - admins get no special treatment in the
  customer-facing booking flow (blocked before the window opens, after the
  event ends, and past the reservation deadline, same as a regular user)
- `admin/manual-booking.feature` - the admin panel's separate manual-booking
  flow still bypasses those guards on purpose, its success toast shows the
  real guest name, and reverting a picked-up ticket asks for confirmation
- `admin/booking-code-lookup.feature` - looking up a booking by its 3-char code
  from the admin dashboard, marking it picked up, and the inline error for a
  code that doesn't exist
- `admin/booking-edit-delete.feature` - editing a booking row's name and
  deleting a booking from the event show page's table
- `admin/booking-csv.feature` - single-event CSV export and import, including
  duplicate comments, conflict resolution, concurrent bookings, editing, skipping,
  auto-placement, changed re-imports, seat quotas and invalid files
- `admin/room-layout-editor.feature` - the floor-plan editor: adding a seating
  block (auto-placed), saving the layout, and deleting a block
- `user/booking-flow.feature` - happy-path seat booking to confirmation
- `user/booking-lifecycle.feature` - two guests sharing a pickup code, and
  cancellation followed by rebooking the released seat
- `user/booking-management.feature` - editing a booking's name and canceling
  the reservation from the user's own "Manage Reservation" page
- `user/seat-selection.feature` - seat-picker edge cases (deselect, max-seats
  cap, blank-name client-side validation, 24-char name limit server-side)
- `user/booking-window.feature` - browsing before the booking window opens
  (banner, hidden booked seats, disabled continue), and redirects for
  sold-out/ended/closed-reservation events
- `user/seat-conflict-redirect.feature` - submitting after someone else took
  the seat mid-checkout redirects cleanly instead of looping
- `user/ui-polish.feature` - error toast persistence/styling, seat-block centering

## Fixtures

`php artisan e2e:seed` (`app/Console/Commands/SeedE2EData.php`) creates one
"E2E Test Room" (10 seats: Block A, Row 1-2, 5 seats each) and thirteen events on
it, each isolated from the others since booking limits are per-event:

- **E2E Test Event** — booking window open, event/deadline in the future.
  Real POSTed bookings/selections against this event are spread across a few
  features, each pinned to its own seat (see comments in `SeedE2EData.php` and
  each feature) to avoid colliding with the shared `e2e-user` account's 2-seat cap.
- **E2E Two Seat Event** and **E2E Rebooking Event** — separate open events for
  the two-guest and cancellation/rebooking scenarios.
- **E2E CSV Import Event** and **E2E CSV Export Event** — separate open events
  for the single-event import and export scenarios.
- **E2E CSV Conflict Event** and **E2E CSV Reimport Event** — separate open
  events for resolving conflicts and re-importing existing bookings.
- **E2E CSV Quota Event** — an open event for testing incomplete seat assignments.
- **E2E CSV Race Event** — an open event for testing a seat booked during preview.
- **E2E Sold Out Event** — `max_tickets` already met by a filler booking.
- **E2E Not Open Event** — `booking_starts_at` in the future. Has a filler
  booking, which must stay hidden while the window isn't open yet.
- **E2E Ended Event** — `starts_at` in the past (`Event::hasEnded()`).
- **E2E Closed Reservation Event** — `reservation_ends_at` in the past but
  `starts_at` still in the future (`Event::isReservationClosed()`, distinct
  guard from `hasEnded()`).

`EventController::index()` only lists events with `reservation_ends_at` in
the future, so "E2E Ended Event" and "E2E Closed Reservation Event" never
show up on `/events` — reach their seat picker by navigating directly to
`/events/{id}/bookings/create` (look the id up via `/admin/events` first,
using an admin-authenticated context).

