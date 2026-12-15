---
name: solid
description: Use when designing or reviewing object-oriented code and applying SOLID principles.
---

# SOLID

Apply these principles where they simplify the current change, not as a reason
to introduce speculative layers or interfaces:

- **Single responsibility:** keep a component focused on one cohesive job.
- **Open/closed:** extend existing behavior without breaking established callers.
- **Liskov substitution:** implementations must honor their advertised contracts.
- **Interface segregation:** keep interfaces focused on what callers need.
- **Dependency inversion:** depend on stable contracts when a real boundary or
  multiple implementations justify one; otherwise prefer direct dependencies.

Follow existing project patterns and cover changed behavior with focused tests.
