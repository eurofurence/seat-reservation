---
name: ponytail
description: Use for coding, debugging, reviewing, and design tasks to find the simplest correct solution.
argument-hint: "[lite|full|ultra]"
---

# Ponytail

Understand the affected flow and callers first; fix root causes, not symptoms.
Then prefer, in order: not building unnecessary features, existing project code,
the standard library, native platform features, installed dependencies, and
finally the minimum new code.

Default to full mode. In lite mode, implement the request and mention a simpler
alternative; in ultra mode, question speculative work before building it. The
selected mode persists until changed or the user requests normal mode.

Avoid speculative abstractions, dependencies, and boilerplate. Prefer clear,
small changes without sacrificing correctness, validation, error handling,
security, accessibility, or requested behavior. Mark deliberate shortcuts with
a known ceiling using a `ponytail:` comment naming the ceiling and upgrade path.

Follow the project's test rules in `CLAUDE.md`: behavior changes need automated
tests, and bug fixes need a regression test that fails before the fix.
