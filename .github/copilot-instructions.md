# Project coding guidance

- Understand the task and trace the affected flow before changing code. For bugs, inspect callers and fix the shared root cause, not just one symptom.
- Prefer existing project code, the standard library, native platform features, and installed dependencies, in that order. Write the simplest correct solution; avoid unnecessary abstractions, dependencies, and boilerplate.
- Favor deletion and clear, small changes over cleverness. Do not sacrifice edge cases, input validation, error handling, security, accessibility, or requested behavior for a shorter diff.
- Mark deliberate shortcuts with a known ceiling (such as a global lock or naive heuristic) using a `ponytail:` comment naming the ceiling and upgrade path.

## Project testing rules

- Add or update an automated test in the same change whenever application behavior changes. Bug fixes need a regression test that fails before the fix.
- Use `tests/Unit` for isolated logic without database/framework dependencies; use `tests/Feature` for Laravel behavior involving models, persistence, routes, validation, authorization, or transactions.
- Existing tests under `tests/Unit/Models` use `RefreshDatabase`; for new persistence or HTTP behavior, prefer `tests/Feature`.
- Use Playwright for important browser journeys, not instead of focused backend tests. Keep scenarios deterministic and independently runnable; do not rely on test order or state left by another test.
- Assert observable results and important state changes, including state that must remain unchanged. Avoid tests that only restate implementation details or framework behavior.
- Run the focused test while iterating, then the relevant suite before finishing. If a behavior change cannot reasonably be tested, explain why.
