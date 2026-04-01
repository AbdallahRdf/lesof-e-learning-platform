---
trigger: always_on
---

# CERES Académie — Global Project Rules

## Tech Stack & Standards
- **Framework:** Laravel 13 (REST API Only). No Blade, Livewire, or Sanctum.
- **Database:** PostgreSQL. Use UUIDs for all Primary Keys.
- **Cache / Session store**: Redis.
- **Frontend**: Next.js 16.
- **Architecture:** Independent Microservices. Each service is a completely independent Laravel 13 app with its own database.
- **Code Style:** PSR-12. For enums use constant-style (UPPER_SNAKE): ADMIN, MODERATOR, GUEST.
- Use PHP Attributes (e.g., `#[Fillable]`) instead of class properties, example:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['first_name', 'last_name', 'phone', 'avatar_url'])]
class User extends Model
{
    use HasFactory;

    protected $keyType = 'string';
    public $incrementing = false;
}
```

- **Validation:** Always use **Form Request** classes. Never validate in Controllers.
- **Responses:** Always use **API Resources**. Never return models or raw arrays.

## Authentication & Identity Bridge
The API Gateway handles primary JWT authentication and injects two headers:
- `X-User-Id` (UUID)
- `X-User-Role` (`user` or `admin`)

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
- Header: `X-Internal-Service-Token`.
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
- Use the error envelope format: {error: {code, type, message, details?}}
- Document all possible response codes per endpoint.