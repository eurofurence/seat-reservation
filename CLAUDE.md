# CLAUDE.md

Project guidance for the EF Seating Reservation admin panel. Prefer the code and tests as the source of truth; use `php artisan route:list` for current routes.

## Stack and domain

- Laravel 13 / PHP 8.5.12+, Inertia.js 3, Vue 3, TypeScript, and shadcn/vue.
- Seating hierarchy: Room -> Block -> Row -> Seat. Events contain bookings for seats.
- Reusable booking logic is in `app/Booking`; admin endpoints are in `app/Http/Controllers/Admin`.
- Admin routes are explicitly declared in `routes/web.php` under the `admin.` name prefix.

## Common commands

```bash
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
php artisan test --filter=TestName
vendor/bin/pint --test
npm run build
npm run type-check
npm run test:e2e
```

`npm run test:e2e` resets the E2E room and associated data; use a disposable database. See [tests/e2e/README.md](./tests/e2e/README.md) for setup and focused runs.

## Laravel and Inertia conventions

- Navigate with Inertia's `Link` and named `route()` helpers; submit forms with `useForm`. Avoid `fetch()` or `window.location` for Inertia navigation and form submissions.
- Controllers return Inertia pages for reads and redirect with flash messages after form submissions. The admin layout displays flash messages as toasts.
- Admin pages use `defineOptions({ layout: AdminLayout })`; don't wrap the page template in the layout manually.
- Vue components use `<script setup lang="ts">`. Import shadcn components from their folder exports (for example, `@/Components/ui/button`).
- Use Laravel validation and preserve existing route names and request field names.

## Domain gotchas

- `Booking::generateUniqueCode()` allocates a 3-character A-Z/0-9 code, collision-checked across reservations. All seats in one reservation share its code. Admin manual bookings (`type: 'admin'`) have no booking code.
- The admin manual-booking endpoint accepts `guest_name` (not `name`).
- Seating cards print picked-up bookings by default. `?include_unpicked=1` includes unpicked bookings, which show a "Not Picked Up" marker.
- Reuse existing booking helpers such as `Booking::withSeatDetails()` rather than duplicating query or seat-layout logic.

## Tests

- Add or update an automated test in the same change whenever application behavior changes. Bug fixes need a regression test that fails before the fix.
- Use `tests/Unit` for isolated logic without database/framework dependencies. Use `tests/Feature` for Laravel behavior involving persistence, HTTP, routes, validation, authorization, or transactions.
- Existing tests under `tests/Unit/Models` use `RefreshDatabase`; prefer `tests/Feature` for new persistence or HTTP behavior.
- Use Playwright for important browser journeys, not instead of focused backend tests. Keep scenarios deterministic and independently runnable; don't rely on test order or state left by another test.
- Assert observable results and important state changes, including state that must remain unchanged. Avoid tests that only restate implementation details or framework behavior.
- Run the focused test while iterating, then the relevant suite. If a behavior change cannot reasonably be tested, explain why.
- The Playwright suite uses one worker because authenticated scenarios share sessions. Don't increase workers without rechecking the session-flash race; `npm run test:e2e` seeds its fixtures first.

## Graphify

- `graphify-out/` is generated locally and must not be committed.
- If `graphify-out/graph.json` exists locally, query it before searching or reading source for a codebase question. After code changes, run `graphify update .` only when Graphify is installed and that local graph exists; see `.claude/skills/graphify/SKILL.md` to set it up.
