---
trigger: always_on
---

# User Service — Specific Rules

## Service Boundary
- **Responsibility:** Personal profile data only (`first_name`, `last_name`, `phone`, `avatar_url`).
- **Forbidden Data:** No emails, no passwords. These live in the Auth Service.
- **Identity:** The `id` is a UUID provided by the Auth Service during creation. It is NOT auto-incremented.

## Endpoint Authorization Matrix

| Method | Endpoint      | Middleware           | Auth Pattern          | Permitted Roles     |
| :---   | :---          | :---                 | :---                  | :---                |
| POST   | `/users`      | `service.auth`       | Internal Shared Token | Auth Service Only   |
| GET    | `/users`      | `gateway.headers`    | Policy (viewAny)      | Admin Only          |
| GET    | `/users/{id}` | `gateway.headers`    | Policy (view)         | Any Authenticated   |
| PUT    | `/users/{id}` | `gateway.headers`    | Policy (update)       | Owner Only          |
| DELETE | `/users/{id}` | `gateway.headers`    | Policy (delete)       | Owner or Admin      |

## Implementation Details
- **Store Endpoint:** Since there is no user context during registration, `POST /users` skips Policy checks and relies entirely on the `InternalServiceOnly` middleware.
- **Policies:** All other endpoints MUST use `UserPolicy`.
- **Infrastructure:**
    - No Redis usage (currently).
    - Database: PostgreSQL.
    - Architecture: Synchronous REST.

## Data Consistency
- On `POST /users`, the `id` must be accepted from the request body (mapping to the Auth Service's account ID).
- Validation must ensure the UUID format is strictly followed.