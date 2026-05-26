# --- Colors ---
RED=\033[0;31m
GREEN=\033[0;32m
YELLOW=\033[1;33m
BLUE=\033[0;34m
CYAN=\033[0;36m
NC=\033[0m  # No Color

.PHONY: setup restart refresh start stop fresh test-all test clear-all clear logs slogs setup-hosts

## Initialize environment files (.env)
setup:
	@echo "Setting up environment files..."
	@find . -name ".env.example" -exec sh -c 'cp -n {} $$(dirname {})/.env' \;
	@echo "$(GREEN)Environments ready. Run 'make start' to boot containers.$(NC)"

## Stop and start all the containers
restart:
	@make stop && make start

## Delete all the containers and volumes and start them again
refresh:
	@make fresh && make start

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
	docker compose exec payment-service php artisan test
	docker compose exec notification-worker php artisan test

## Clear caches for all Laravel services
clear-all:
	docker compose exec api-gateway php artisan optimize:clear
	docker compose exec user-service php artisan optimize:clear
	docker compose exec auth-service php artisan optimize:clear
	docker compose exec course-service php artisan optimize:clear
	docker compose exec payment-service php artisan optimize:clear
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

setup-hosts:
	@echo "Checking hosts file for 'weed-s3' entry..."
	@$(MAKE) _detect-and-setup-hosts

# Internal helper: OS detection and action
_detect-and-setup-hosts:
ifeq ($(OS),Windows_NT)
	@echo "Detected Windows"
	@powershell -ExecutionPolicy Bypass -Command " \
		$$hostsPath = '$$env:SystemRoot\System32\drivers\etc\hosts'; \
		$$entry = '127.0.0.1 weed-s3'; \
		if (Select-String -Path $$hostsPath -Pattern '^\s*127\.0\.0\.1\s+weed-s3\s*$$' -Quiet) { \
			Write-Host 'Entry already exists.'; \
		} else { \
			Write-Host 'Adding entry (requires admin privileges)...'; \
			Start-Process powershell -Verb RunAs -ArgumentList '-Command', \"Add-Content -Path $$hostsPath -Value \\\"`n$$entry\\\"\"; \
		} \
	"
else
	@echo "Detected $(shell uname -s)"
	@if grep -q "^127\.0\.0\.1\s\+weed-s3\s*$$" /etc/hosts 2>/dev/null; then \
		echo "Entry already exists in /etc/hosts"; \
	else \
		echo "Adding '127.0.0.1 weed-s3' to /etc/hosts (requires sudo)"; \
		sudo sh -c "echo '127.0.0.1 weed-s3' >> /etc/hosts"; \
		echo "Entry added."; \
	fi
endif