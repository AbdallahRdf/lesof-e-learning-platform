---
description: Initialize a new Laravel 13 service stripped for REST API development. Creates the project, removes the web layer, sets up API routing, copies env files, and creates Docker files.
---

1. Ask for service name
Ask the user: "What is the name of the new service? (e.g. auth-service, course-service)"
Wait for the response and store the answer as SERVICE_NAME and use it to replace all occurrences of `{{SERVICE_NAME}}` in subsequent steps.

2. Create Laravel project
// turbo
Run: `composer create-project laravel/laravel:13.2.0 services/{{SERVICE_NAME}} --prefer-dist`

3. Strip web layer — delete frontend assets and web routes
// turbo
Delete the following files and folders inside `services/{{SERVICE_NAME}}/`:
- `vite.config.js`
- `README.md`
- `package.json`
- `resources/css/` folder
- `resources/js/` folder
- `routes/web.php` and `routes/console.php`
Do NOT delete `resources/views/` — keep it as an empty directory that only has `.gitkeep` file for git to track it, that is to avoid Laravel optimize errors

3. Add OpenAPI spec:
	Create `docs/openapi.yaml` inside `services/{{SERVICE_NAME}}/`.

4. Add api.php route file
// turbo
Create `services/{{SERVICE_NAME}}/routes/api.php` with the following content:
```php
<?php

use Illuminate\Support\Facades\Route;
```

5. Register api.php in bootstrap/app.php
Open `services/{{SERVICE_NAME}}/bootstrap/app.php` and replace the `withRouting` block with:
```php
->withRouting(
    api: __DIR__.'/../routes/api.php',
    apiPrefix: 'api',
    health: '/up',
)
```
Remove the `web:` and `commands:` lines from withRouting entirely.

7. Copy environment files
// turbo
Run the following commands:
```bash
cp services/{{SERVICE_NAME}}/.env.example services/{{SERVICE_NAME}}/.env
cp services/{{SERVICE_NAME}}/.env.example services/{{SERVICE_NAME}}/.env.testing
cp services/{{SERVICE_NAME}}/.env.example services/{{SERVICE_NAME}}/.env.testing.example
```

8. Update .env.example and .env.testing.example database connection
For API Gateway, there is no database connection, so skip this step.
For creating the database name you need to apply these steps on {{SERVICE_NAME}}:
 - remove this `-service` from it if it contains it.
 - make it lowercase.
 - make it plural, except if it is `auth` 
 - prefix it with `ceres_`
the end result should be similar to: `auth-service` -> `ceres_auth`, `course-service` -> `ceres_courses`, `user-service` -> `ceres_users`...
 
// turbo
In `services/{{SERVICE_NAME}}/.env.example`, update the database block to:
```
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE={{database_name}}
DB_USERNAME=postgres
DB_PASSWORD=postgres
```

// turbo
In `services/{{SERVICE_NAME}}/.env.testing.example`, update the database block to:
```
APP_ENV=testing
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE={{database_name}}_test
DB_USERNAME=postgres
DB_PASSWORD=postgres
```

9. Create .dockerignore
// turbo
Create `services/{{SERVICE_NAME}}/.dockerignore` with the following content:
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
```

10. Create Dockerfile
// turbo
Create `services/{{SERVICE_NAME}}/Dockerfile` with the following content:

```dockerfile
FROM serversideup/php:8.5-fpm-nginx-alpine AS base

USER root  

RUN install-php-extensions gd  

USER www-data 

WORKDIR /var/www/html  

COPY composer.json composer.lock ./

RUN composer install --no-scripts --no-autoloader 

# ---- dev stage ----
FROM base AS dev

ARG USER_ID

ARG GROUP_ID

USER root

RUN docker-php-serversideup-set-id www-data $USER_ID:$GROUP_ID && \

docker-php-serversideup-set-file-permissions --owner $USER_ID:$GROUP_ID --service nginx

USER www-data

COPY --chown=www-data:www-data . .

RUN composer dump-autoload --optimize

# ---- prod stage ----
FROM base AS prod

COPY --chown=www-data:www-data . .

USER www-data

RUN composer dump-autoload --optimize
```

11. Verify
// turbo
Run: `cd services/{{SERVICE_NAME}} && php artisan --version`
Confirm the output shows Laravel 13.x before proceeding.

12. Summary
Inform the user that the service is ready with:
- Laravel 13 REST API skeleton
- Web layer removed
- `docs/openapi.yaml` was added
- api.php registered
- .env, .env.testing, .env.testing.example created
- Dockerfile and .dockerignore in place
- Next step: add the service to compose.override.yaml and compose.prod.yaml, then build the Docker image