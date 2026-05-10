# CERES Académie

*[Anglais](../README.md)*

### Aperçu

CERES Académie est une plateforme éducative modulaire conçue pour deux objectifs principaux :

* **Cours & Certification** — Les utilisateurs suivent des cours structurés composés de leçons. À la fin de chaque cours, ils passent une évaluation finale. En cas de réussite (score ≥ 80%), un certificat est automatiquement délivré.
* **Préparation aux Concours** — Les utilisateurs peuvent accéder à des concours autonomes sous forme de QCM pour se préparer aux examens externes. Ces concours ne délivrent pas de certificats — ils servent exclusivement d'outils d'entraînement et de préparation.

Les cours et les concours suivent un **modèle freemium** : certains contenus sont gratuits, tandis que l'accès premium nécessite un paiement en ligne ou un virement bancaire validé. Les administrateurs peuvent également accorder ou révoquer l'accès premium manuellement.

### Architecture

Le système utilise une architecture microservices derrière une API Gateway unique, soutenue par un traitement asynchrone en arrière-plan :

| Composant | Type | Responsabilité |
| --- | --- | --- |
| `api-gateway` | Service | Point d'entrée unique — validation JWT, routage des requêtes |
| `auth-service` | Service | Inscription, connexion, émission de JWT, gestion des sessions Redis |
| `user-service` | Service | Gestion des profils et des rôles utilisateurs |
| `course-service` | Service | Cours, leçons, inscriptions, évaluations, certificats |
| `contest-service` | Service | Concours QCM autonomes, tentatives, notation |
| `payment-service` | Service | Paiements en ligne (Stripe), virements bancaires, accès premium |
| `notification-service` | Service | Emails et alertes système internes |
| `media-server` | Infra | Streaming vidéo, hébergement de fichiers et livraison d'actifs |
| `workers / schedulers` | Async | Consommation RabbitMQ, synchro de progression vidéo, tâches planifiées |

**Frontend :** Next.js 16 (App Router)

**Backend :** Laravel 12 (chaque service est une application indépendante)

**Base de données :** PostgreSQL (une base par service)

**Message Broker :** RabbitMQ

**Cache / Sessions :** Redis

### Prérequis

* Docker & Docker Compose
* Utilitaire `make`

### Mise en Route

Nous utilisons un `Makefile` pour simplifier l'environnement de développement local.

```bash
# 1. Cloner le dépôt
git clone https://github.com/OtmanSkoolution/CERES_Academy.git
cd CERES_Academy

# 2. Configurer automatiquement tous les fichiers d'environnement (.env)
make setup

# 3. Lancer l'infrastructure et tous les services
make start

```

**Commandes utiles :**

* `make stop` — Arrêter tous les conteneurs.
* `make logs` — Suivre les logs de tous les conteneurs.
* `make test-all` — Exécuter les suites de tests de tous les microservices.
* `make fresh` — Supprimer tous les conteneurs et volumes (Efface la base de données).

**Points d'accès :**

* API Gateway : `http://localhost:8000`
* Frontend : `http://localhost:3000`

### Structure du Projet

```text
CERES_Academy/
├── .agents/                 # Règles et guides des flux de travail IA
├── .github/workflows/       # Pipelines CI par service
├── docker/                  
│   ├── nginx/               # Configurations du proxy inverse
│   ├── postgres/            # init.sql — crée les bases de données au démarrage
│   └── redis/               # Config mémoire, éviction et ACL
├── docs/                    # Localisation et documentation détaillée
├── services/                # Répertoire des microservices
│   ├── api-gateway/
│   ├── auth-service/
│   ├── contest-service/
│   ├── course-service/
│   ├── notification-service/
│   ├── payment-service/   
│   └── user-service/
├── .env.example             # Variables d'environnement par défaut (racine)
├── compose.yaml             # Topologie Docker de base
├── compose.override.yaml    # Surcharges pour le développement local
├── compose.prod.yaml        # Surcharges pour l'environnement de production
├── Makefile                 # Gestionnaire de tâches de développement
└── README.md

```

### Développement

Chaque service possède son propre pipeline CI dans `.github/workflows/`. Tous les pipelines doivent être valides avant toute fusion vers `main`.

Convention de branche : `feat/<nom-du-service>` par phase, fusionnée via Pull Request une fois que la CI est au vert.