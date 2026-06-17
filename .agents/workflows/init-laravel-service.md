---
description: Initialize a new Laravel 12 service stripped for REST API development. Creates the project, removes the web layer, sets up API routing, copies env files, and creates Docker files.
---

## Step 1: Gather Service Specifications
Ask the user: "What is the name of the new service? (e.g., auth-service, course-service)"
Wait for the response and store the answer as `SERVICE_NAME`. Replace all occurrences of `{{SERVICE_NAME}}` in subsequent steps.

Ask the user: "Will this service communicate with RabbitMQ? (yes/no)"
Wait for the response and store it as a boolean variable `USE_RABBITMQ`.

Ask the user: "Will this service handle files or communicate with the SeaweedFS storage server? (yes/no)"
Wait for the response and store it as a boolean variable `USE_STORAGE`.

---

## Step 2: Create Laravel Project
Run the following commands sequentially to initialize the clean architecture skeleton:

Run: 
```bash
composer create-project laravel/laravel:12 services/{{SERVICE_NAME}} --prefer-dist
````

Run:

Bash

```
cd services/{{SERVICE_NAME}} && composer require doctrine/dbal
```

Run:

Bash

```
cd services/{{SERVICE_NAME}} && composer require --dev larastan/larastan
```

If `USE_RABBITMQ` is true, run:

Bash

```
cd services/{{SERVICE_NAME}} && composer require vladimir-yuldashev/laravel-queue-rabbitmq:^14
```

If `USE_STORAGE` is true, run:

Bash

```
cd services/{{SERVICE_NAME}} && composer require league/flysystem-aws-s3-v3:^3
```

## Step 3: Strip Monolithic Web Layer

Remove all unnecessary frontend scaffolding and standard web features to optimize the microservice footprint.

Delete the following files and folders inside `services/{{SERVICE_NAME}}/`:

- `vite.config.js`
    
- `README.md`
    
- `package.json`
    
- `resources/css/` (entire folder)
    
- `resources/js/` (entire folder)
    
- `routes/web.php`
    
- `routes/console.php`
    

> [!WARNING]
> 
> Do NOT delete the `resources/views/` directory. Empty it out completely, but leave a `.gitkeep` file inside it to ensure Git tracks the folder. This prevents Laravel bootstrap optimization mechanisms from throwing fatal runtime compilation errors.

Remove the default boilerplate entity, model factories, and global migrations:

- `app/Models/User.php`
    
- `database/factories/UserFactory.php`
    
- Delete all files inside `database/migrations/*`
    

## Step 4: Add API Routing & Documentation

Create the specialized API entrypoints and architectural documentation layout.

Create `docs/openapi.yaml` inside `services/{{SERVICE_NAME}}/` to prepare for API contract design.

Create `services/{{SERVICE_NAME}}/routes/api.php` with the following content:

PHP

```
<?php

use Illuminate\Support\Facades\Route;

// Microservice API Contract routes go here
```

Create `services/{{SERVICE_NAME}}/phpstan.neon.dist` with the following content:

```yaml
includes:
    - vendor/larastan/larastan/extension.neon

parameters:
    paths:
        - app/

    level: 5
```

Open `services/{{SERVICE_NAME}}/bootstrap/app.php` and replace the `withRouting` block entirely to drop web and command routing definitions:

PHP

```
->withRouting(
    api: __DIR__.'/../routes/api.php',
    apiPrefix: 'api',
    health: '/up',
)
```

## Step 5: Update Configuration Profiles (.env and phpunit)

Calculate the normalized, pluralized database schema name dynamically based on the target service name.

### Database Name Derivation Logic:

1. Strip trailing `-service` strings from `{{SERVICE_NAME}}`.
    
2. Force the entire string into lowercase.
    
3. Pluralize the string (Exception: If string equals `auth`, keep it singular as `auth`).
    
4. Prefix the resulting string with `ceres_`.
    
    _(Examples: `auth-service` -> `ceres_auth`, `course-service` -> `ceres_courses`, `user-service` -> `ceres_users`)_
    

Store this derived value as `{{DATABASE_NAME}}`.

### Environment Configuration Updates:

Modify `services/{{SERVICE_NAME}}/.env.example` to enforce PostgreSQL defaults and cleanly append messaging layer variables if RabbitMQ integration is requested:

Ini, TOML

```
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE={{DATABASE_NAME}}
```

If `USE_RABBITMQ` is true, append the following block to `services/{{SERVICE_NAME}}/.env.example`:

Ini, TOML

```

QUEUE_CONNECTION=rabbitmq
QUEUE_FAILED_DRIVER=null

RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
```

Modify `services/{{SERVICE_NAME}}/phpunit.xml` to match testing database isolation parameters:

XML

```
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="{{DATABASE_NAME}}_test"/>
<env name="DB_HOST" value="postgres"/>
<env name="DB_PORT" value="5432"/>
```

## Step 6: Create .dockerignore

Create `services/{{SERVICE_NAME}}/.dockerignore` to prevent mounting cache engines or vendor blocks during physical image compilation phases:

Plaintext

```
.env*
.gitignore
.gitattributes
.editorconfig
.phpunit.result.cache
node_modules/
vendor/
storage/logs/*.log
storage/framework/cache/*
storage/framework/sessions/*
storage/framework/views/*
bootstrap/cache/*
```

## Step 7: Create Architecture-Optimized Dockerfile

Create `services/{{SERVICE_NAME}}/Dockerfile`. This manifest dynamically resolves native PHP extension dependencies based on whether the microservice handles message queues or multimedia storage layers.

Dockerfile

```
FROM serversideup/php:8.5-fpm-nginx-alpine@sha256:d27a51b081a9031fb6a4fd594691e7651b25f4cf7e687f664c614d63ab581e2b AS base

USER root  

RUN install-php-extensions sockets amqp

USER www-data 

WORKDIR /var/www/html  

COPY composer.json composer.lock ./

RUN composer install --no-scripts --no-autoloader 

# ---- Dev Stage ----
FROM base AS dev

ARG USER_ID
ARG GROUP_ID

USER root

RUN docker-php-serversideup-set-id www-data $USER_ID:$GROUP_ID && \
	docker-php-serversideup-set-file-permissions --owner $USER_ID:$GROUP_ID --service nginx

USER www-data

COPY --chown=www-data:www-data . .

RUN composer dump-autoload --optimize

# ---- Prod Stage ----
FROM base AS prod

COPY --chown=www-data:www-data . .

USER www-data

RUN composer dump-autoload --optimize

```

## Step 8: Execution Verification

Execute internal validation diagnostics to ensure framework initialization succeeded cleanly.

Run:

Bash

```
cd services/{{SERVICE_NAME}} && php artisan --version
```

Confirm the output returns a valid `Laravel 12.x` distribution footprint.

## Summary Report

Notify the completion state with the following payload structure:

"Microservice API engine skeleton `{{SERVICE_NAME}}` has been provisioned:

- Laravel 12 REST framework clean build initialized
    
- Web view engine layers safely stripped
    
- Documentation tracking block (`docs/openapi.yaml`) created
    
- API kernel hooks registered inside `bootstrap/app.php`
    
- Dynamic database constraints map to schema: `{{DATABASE_NAME}}`
    
- Adaptive runtime manifest (Dockerfile) tailored to selected dependencies