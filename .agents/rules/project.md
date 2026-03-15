---
trigger: always_on
---

# CERES Académie — Project Rules

## Tech Stack
- Backend: Laravel 12, REST API only (no Blade, no Livewire, no Sanctum)
- Database: PostgreSQL (never MySQL syntax)
- Cache / Session store: Redis
- Frontend: Next.js 16, App Router
- Architecture: Microservices — each service is a completely independent Laravel 12 app with its own database

## Learning Mode
The developer is learning while building. When writing or explaining code:
- Briefly explain WHY you made each significant choice (one sentence is enough)
- If you use a Laravel feature, a Redis command, or a PostgreSQL-specific syntax the developer may not know, add a short inline comment explaining what it does
- Do not assume familiarity with Laravel in REST API mode — the developer knows Laravel for monolithic apps

## Code Style
- PHP: PSR-12
- Validation: always use Form Request classes — never validate inside controllers
- Responses: always use Laravel API Resources — never return Eloquent models directly
- Primary keys: always UUID, never auto-increment integers