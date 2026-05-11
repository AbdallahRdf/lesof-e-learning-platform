# --- Colors ---
RED=\033[0;31m
GREEN=\033[0;32m
YELLOW=\033[1;33m
BLUE=\033[0;34m
CYAN=\033[0;36m
NC=\033[0m  # No Color

.PHONY: setup start stop fresh test-all clear-all test logs slogs

## Initialize environment files (.env)
setup:
	@echo "Setting up environment files..."
	@find . -name ".env.example" -exec sh -c 'cp -n {} $$(dirname {})/.env' \;
	@echo "$(GREEN)Environments ready. Run 'make start' to boot containers.$(NC)"

## Boot all containers in background
start:
	docker compose up -d

## Stop all containers
stop:
	docker compose down

## Nuke it: Stop containers and delete volumes (Wipes DB)
fresh:
	docker compose down -v

## Clear all caches and run ALL tests
test-all: clear-all
	@echo "$(GREEN)Running all service tests...$(NC)"
	docker compose exec api-gateway php artisan test
	docker compose exec user-service php artisan test
	docker compose exec auth-service php artisan test
	docker compose exec course-service php artisan test
	docker compose exec notification-worker php artisan test

## Clear caches for all Laravel services
clear-all:
	docker compose exec api-gateway php artisan optimize:clear
	docker compose exec user-service php artisan optimize:clear
	docker compose exec auth-service php artisan optimize:clear
	docker compose exec course-service php artisan optimize:clear
	docker compose exec notification-worker php artisan optimize:clear

## Run tests for a specific service (e.g., make test s=course-service)
test:
	docker compose exec $(s) php artisan optimize:clear
	docker compose exec $(s) php artisan test

## Clear caches for a single service
clear:
	docker compose exec $(s) php artisan optimize:clear

## Tail container logs (e.g., make logs or make logs s=course-service)
logs:
	docker compose logs -f $(s)

## Follow internal Laravel logs for a service (e.g., make slogs s=course-service)
slogs:
	docker compose exec $(s) tail -fn5 storage/logs/laravel.log