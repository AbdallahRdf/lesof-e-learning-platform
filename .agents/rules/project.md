---
trigger: always_on
---

# LESOF Académie — Global Project Rules

## Tech Stack & Standards
- **Framework:** Laravel 12 (REST API Only). No Blade, Livewire, or Sanctum.
- **Database:** PostgreSQL. Use UUIDs for all Primary Keys.
- **Cache / Session store:** Redis.
- **Message Broker:** RabbitMQ. Used for async inter-service communication.
- **Frontend:** Next.js 16.
- **Architecture:** Independent Microservices. Each service is a completely independent Laravel 12 app with its own database.
- **Code Style:** PSR-12. For enums use constant-style (UPPER_SNAKE): ADMIN, MODERATOR, GUEST.
- **Validation:** Always use **Form Request** classes. Never validate in Controllers.
- **Responses:** Always use **API Resources**. Never return models or raw arrays.

## Application Architecture Pattern
- Use the **Service Layer** pattern. Controllers are thin — they receive validated input, delegate to a service class, and return a response.
- Business logic belongs in `app/Services/`. Controllers must not contain business logic.
- For complex flows with multiple steps or external calls (e.g., registration saga, session issuance), extract logic into dedicated service classes.
- Use **Dependency Injection** via constructor. Never use `app()` inside service classes or factories.

## Inter-Service Communication
### Synchronous (HTTP)
- Used when the caller needs the result to continue (e.g., registration — Auth must confirm User Service created the profile before issuing tokens).
- Use Laravel HTTP Client (`Http::` facade) with timeout and retry on connection failures.
- Protect internal endpoints with `x-internal-service-token` header middleware (`InternalServiceOnly`).
- Apply SAGA pattern for rollback on failure: if a downstream call fails, undo the upstream operation before returning an error.

### Asynchronous (RabbitMQ)
- Used when the caller does not need the result to continue (e.g., account deletion — Auth marks account deleted and returns immediately, User Service cleans up asynchronously).
- Publisher dispatches a **Job** to a named RabbitMQ queue. The Job carries only the data needed by the consumer — no business logic on the publishing side.
- Consumer runs `php artisan queue:work` as its primary process. It picks up the Job and performs the action (e.g., send email, delete profile).
- Package: `vladimir-yuldashev/laravel-queue-rabbitmq`.
- Configure `QUEUE_CONNECTION=rabbitmq` in `.env` for services that publish or consume.

## Authentication & Identity Bridge
The API Gateway handles primary JWT authentication and injects two headers:
- `x-user-id` (UUID)
- `x-user-role` (`user` or `admin`)

When the request is redirected to the auth-service, an additional header is also injected: `x-session-id`.

**The "Virtual Auth" Strategy:**
Individual microservices MUST map these headers to a `GenericUser` in middleware:
1. Extract headers.
2. Instantiate `new \Illuminate\Auth\GenericUser(['id' => $id, 'role' => $role])`.
3. Set globally via `Auth::setUser($genericUser)`.

**Never** install Sanctum. **Always** use this virtual auth bridge to enable native Laravel features.

## Authorization Logic
- **Resource Authorization:** Use **Laravel Policies**. Even though we don't have a local session, the `GenericUser` bridge allows `Gate::authorize()` to work.
- **Placement:** Keep Controllers thin. Authorization logic belongs in Policies. Ownership checks (e.g., `$user->id === $resource->user_id`) belong in the Policy `update` or `delete` methods.
- **Fail-Fast:** Use `Gate::authorize()` at the start of controller methods.

## Inter-Service Security (S2S)
- Private endpoints (e.g., `POST /users`) are protected by a **Shared Secret**.
- Header: `x-internal-service-token`.
- Middleware: `InternalServiceOnly`.
- Logic: If the token in the header does not match `config('services.internal.token')`, abort 403.
- **Assume zero-trust:** Network isolation is the shell; the token is the lock.

## Documentation & AI Interaction
- Explain **WHY** a pattern is used in the chat, not in code comments.
- No docblocks that repeat code signatures.
- Comment only the "why" for non-obvious architectural constraints.

## API Documentation
- Each service has a `docs/openapi.yaml` file following OpenAPI 3.0 spec.
- Generate it after all endpoints are implemented and tested.
- Use the error envelope format: `{error: {code, type, message, details?}}`
- Document all possible response codes per endpoint.