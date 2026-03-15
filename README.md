# CERES Académie

*[Français](docs/README-fr.md)*

### Overview

CERES Académie is a modular educational web platform designed for two purposes:

- **Courses & Certification** — Users follow structured courses made up of lessons. At the end of each course, they take a final evaluation. If they pass (score ≥ 80%), a certificate is automatically issued.
- **Contest Preparation** — Users can access standalone QCM-based contests to prepare for external exams (*concours*). Contests have no certificates — they exist purely as practice and preparation tools.

Both courses and contests follow a **freemium model**: some content is freely accessible, while premium content requires either an online payment or a validated bank transfer. Administrators can also grant or revoke premium access manually.

### Architecture

The system is composed of six independent services behind a single API Gateway:

| Service | Responsibility |
|---------|---------------|
| `api-gateway` | Single entry point — JWT validation, session check, request routing |
| `auth-service` | Registration, login, JWT issuance, Redis session management |
| `user-service` | User profile management |
| `course-service` | Courses, lessons, enrollments, evaluations, certificates |
| `contest-service` | Standalone QCM contests for exam preparation, attempts, scoring |
| `payment-service` | Online payments (Stripe) and bank transfers, premium access triggers |

**Frontend:** Next.js 16 (App Router)  
**Backend:** Laravel 12 (each service is an independent app)  
**Database:** PostgreSQL (one database per service)  
**Session store:** Redis  

### Prerequisites

- Docker & Docker Compose
- PHP 8.2+ and Composer (for running Artisan outside containers)
- Node.js 20+ and pnpm

### Getting Started

```bash
# Clone the repository
git clone https://github.com/your-username/ceres-academie.git
cd ceres-academie

# Copy environment files for each service
cp services/auth-service/.env.example services/auth-service/.env
cp services/user-service/.env.example services/user-service/.env
# ... repeat for each service

# Start all containers (PostgreSQL, Redis, all services)
make up

# Run migrations for each service
make migrate
```

API Gateway: `http://localhost:8000`  
Frontend: `http://localhost:3000`

### Project Structure

```
ceres-academie/
├── services/
│   ├── api-gateway/
│   ├── auth-service/
│   ├── user-service/
│   ├── course-service/
│   ├── contest-service/
│   └── payment-service/
├── frontend/
├── docker/
│   ├── postgres/        # init.sql — creates all service databases on first boot
│   └── redis/           # redis.conf — memory and eviction config
├── docs/
│   └── system-design.md
├── docker-compose.yml
├── docker-compose.prod.yml
├── Makefile
└── .agent/
    └── rules/
        └── project.md
```

### Make Commands

| Command | Description |
|---------|-------------|
| `make up` | Start all containers |
| `make down` | Stop all containers |
| `make logs` | Tail logs from all services |
| `make fresh` | Wipe volumes and restart from scratch |
| `make migrate` | Run migrations on all services |

### Development

Each service has its own CI pipeline in `.github/workflows/`. All pipelines must pass before merging to `main`.

Branch convention: `feat/<service-name>` per phase, merged via PR once CI is green.
