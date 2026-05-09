# --- Colors ---
RED=\033[0;31m
GREEN=\033[0;32m
YELLOW=\033[1;33m
BLUE=\033[0;34m
CYAN=\033[0;36m
NC=\033[0m  # No Color

.PHONY: setup start stop test test-all test-gateway test-user test-auth test-course test-notification test-auth clear-all gateway-logs user-logs auth-logs course-logs notification-logs docker-logs gateway-clogs user-clogs auth-clogs course-clogs notification-clogs

# 1. Project Setup
setup:
	@echo "$(CYAN)Setting up environment files...$(NC)"
	@find . -name ".env.example" -exec sh -c 'cp -n {} $$(dirname {})/.env' \;
	@echo "$(GREEN)Environments ready. Run 'make start' to boot containers.$(NC)"

# Boot all containers
start:
	docker compose up -d

# Stop all containers
stop:
	docker compose down

# Clear cache + test all services
test: clear-all test-all

clear-all:
	docker compose exec api-gateway php artisan optimize:clear
	docker compose exec user-service php artisan optimize:clear
	docker compose exec auth-service php artisan optimize:clear
	docker compose exec course-service php artisan optimize:clear
	docker compose exec notification-worker php artisan optimize:clear

test-all: 
	@echo "$(GREEN)Running all service tests...$(NC)"
	docker compose exec api-gateway php artisan test
	docker compose exec user-service php artisan test
	docker compose exec auth-service php artisan test
	docker compose exec course-service php artisan test
	docker compose exec notification-worker php artisan test

# Run specific service tests
test-gateway:
	docker compose exec api-gateway php artisan optimize:clear
	docker compose exec api-gateway php artisan test

test-user:
	docker compose exec user-service php artisan optimize:clear
	docker compose exec user-service php artisan test

test-auth:
	docker compose exec auth-service php artisan optimize:clear
	docker compose exec auth-service php artisan test

test-course:
	docker compose exec course-service php artisan optimize:clear
	docker compose exec course-service php artisan test

test-notification:
	docker compose exec notification-worker php artisan optimize:clear
	docker compose exec notification-worker php artisan test

# follow logs of a service
gateway-logs:
	docker compose exec api-gateway tail -fn5 storage/logs/laravel.log

user-logs:
	docker compose exec user-service tail -fn5 storage/logs/laravel.log

auth-logs:
	docker compose exec auth-service tail -fn5 storage/logs/laravel.log

course-logs:
	docker compose exec course-service tail -fn5 storage/logs/laravel.log

notification-logs:
	docker compose exec notification-worker tail -fn5 storage/logs/laravel.log

# Docker compose logs (container stdout/stderr)
docker-logs:
	docker compose logs -f

gateway-clogs:
	docker compose logs -f api-gateway

user-clogs:
	docker compose logs -f user-service

auth-clogs:
	docker compose logs -f auth-service

course-clogs:
	docker compose logs -f course-service

notification-clogs:
	docker compose logs -f notification-worker