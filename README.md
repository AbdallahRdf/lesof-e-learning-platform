# CERES Académie

*[Français](docs/README-fr.md)*

### Overview

CERES Académie is a modular educational web platform designed for two purposes:

* **Courses & Certification** — Users follow structured courses made up of lessons. At the end of each course, they take a final evaluation. If they pass (score ≥ 80%), a certificate is automatically issued.
* **Contest Preparation** — Users can access standalone QCM-based contests to prepare for external exams (*concours*). Contests have no certificates — they exist purely as practice and preparation tools.

Both courses and contests follow a **freemium model**: some content is freely accessible, while premium content requires either an online payment or a validated bank transfer. Administrators can also grant or revoke premium access manually.

### Architecture

The system utilizes a microservices architecture behind a single API Gateway, supported by asynchronous background processing and distributed storage:

| Component | Type | Responsibility |
| --- | --- | --- |
| `api-gateway` | Service | Single entry point — JWT validation, request routing |
| `auth-service` | Service | Registration, login, JWT issuance, session management |
| `user-service` | Service | User profile and role management |
| `course-service` | Service | Courses, lessons, enrollments, evaluations, certificates |
| `contest-service` | Service | Standalone QCM contests, attempts, scoring |
| `payment-service` | Service | Online payments (Stripe), bank transfers, premium triggers |
| `notification-service` | Service | Email and internal system alerts |
| `media-server (SeaweedFS)` | Infra | S3-compatible storage (`weed-s3`), video streaming, and asset delivery |
| `workers / schedulers` | Async | RabbitMQ message consumption, video progress syncing, scheduled tasks |

**Frontend:** Next.js 16 (App Router)

**Backend:** Laravel 12 (each service is an independent app)

**Database:** PostgreSQL (one database per service)

**Message Broker:** RabbitMQ

**Cache / Sessions:** Redis

### Prerequisites

* Docker & Docker Compose
* `make` utility
* Root privileges (required once for local domain translation/hosts configuration)

### Getting Started

We use a `Makefile` to streamline the local development environment. 

> ⚠️ **Crucial Step:** You must configure both your environment variables and your local network routing before booting up the services, or internal microservice communications with the storage infrastructure will fail.

```bash
# 1. Clone the repository
git clone [https://github.com/OtmanSkoolution/CERES_Academy.git](https://github.com/OtmanSkoolution/CERES_Academy.git)
cd CERES_Academy

# 2. Generate and setup all local environment files automatically
make setup

# 3. Append the required 'weed-s3' domain map into your system /etc/hosts file
sudo make setup-hosts

# 4. Boot up the infrastructure and all microservices
make start

```

**Helpful Commands:**

* `make stop` — Stop all containers.
* `make logs` — Tail stdout logs for all running containers.
* `make test-all` — Run the test suites for all microservices.
* `make fresh` — Nuke all containers and volumes (Wipes the database).

**Access Points:**

* API Gateway: `http://localhost:8000`
* Frontend: `http://localhost:3000`
* SeaweedFS S3 Endpoint: `http://weed-s3:8333` (Once hosts file is updated)

### Project Structure

```text
CERES_Academy/
├── .agents/                 # AI workflow rules and guidelines
├── .github/workflows/       # CI pipelines per service
├── docker/                  
│   ├── nginx/               # Reverse proxy configurations
│   ├── postgres/            # init.sql — creates service DBs on boot
│   └── redis/               # Memory, eviction, and ACL configs
├── docs/                    # Localization and extensive documentation
├── services/                # Microservices directory
│   ├── api-gateway/
│   ├── auth-service/
│   ├── contest-service/
│   ├── course-service/
│   ├── notification-service/
│   ├── payment-service/   
│   └── user-service/
├── .env.example             # Root default local environment variables
├── .env.prod.example        # Root production environment variables template
├── compose.yaml             # Base Docker topology
├── compose.override.yaml    # Local development overrides
├── compose.prod.yaml        # Production environment overrides
├── Makefile                 # Developer task runner
└── README.md

```

### Development

Each service has its own CI pipeline in `.github/workflows/`. All pipelines must pass before merging to `main`.

Branch convention: `feat/<service-name>` per phase, merged via PR once CI is green.