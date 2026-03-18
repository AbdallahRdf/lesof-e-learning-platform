# CERES Académie

*[Anglais](../README.md)*


### Présentation

CERES Académie est une plateforme web éducative modulaire conçue autour de deux axes principaux :

- **Cours & Certification** — Les utilisateurs suivent des cours structurés composés de leçons. À la fin de chaque cours, une évaluation finale est proposée. En cas de réussite (score ≥ 80 %), un certificat est délivré automatiquement.
- **Préparation aux concours** — Les utilisateurs accèdent à des concours indépendants sous forme de QCM afin de se préparer aux examens externes. Les concours ne donnent lieu à aucune certification — ils constituent uniquement un outil d'entraînement et de préparation.

Les deux types de contenus suivent un **modèle freemium** : certains contenus sont accessibles librement, tandis que les contenus premium nécessitent un paiement en ligne ou un virement bancaire validé. Les administrateurs peuvent également accorder ou révoquer un accès premium manuellement.

### Architecture

Le système est composé de six services indépendants accessibles via un API Gateway unique :

| Service | Responsabilité |
|---------|---------------|
| `api-gateway` | Point d'entrée unique — validation JWT, vérification de session, routage |
| `auth-service` | Inscription, connexion, génération de JWT, gestion des sessions Redis |
| `user-service` | Gestion des profils utilisateurs |
| `course-service` | Cours, leçons, inscriptions, évaluations, certificats |
| `contest-service` | Concours QCM indépendants pour la préparation aux examens |
| `payment-service` | Paiements en ligne (Stripe) et virements bancaires, attribution des accès premium |

**Frontend :** Next.js 16 (App Router)  
**Backend :** Laravel 13 (chaque service est une application indépendante)  
**Base de données :** PostgreSQL (une base par service)  
**Stockage de sessions :** Redis  

### Prérequis

- Docker & Docker Compose
- PHP 8.2+ et Composer (pour exécuter Artisan hors conteneur)
- Node.js 20+ et pnpm

### Démarrage rapide

```bash
# Cloner le dépôt
git clone https://github.com/your-username/ceres-academie.git
cd ceres-academie

# Copier les fichiers d'environnement pour chaque service
cp services/auth-service/.env.example services/auth-service/.env
cp services/user-service/.env.example services/user-service/.env
# ... répéter pour chaque service

# Démarrer tous les conteneurs (PostgreSQL, Redis, tous les services)
docker compose up -d
```

API Gateway : `http://localhost:8000`  
Frontend : `http://localhost:3000`

### Structure de projet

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
└── .agent/
    └── rules/
        └── project.md
```

### Développement

Chaque service dispose de son propre pipeline CI dans `.github/workflows/`. Tous les pipelines doivent passer avant toute fusion vers `main`.

Convention de branches : `feat/<nom-du-service>` par phase, fusionné via PR une fois le CI vert.

