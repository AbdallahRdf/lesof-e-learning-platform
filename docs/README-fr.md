# LESOF Académie

*[Anglais](../README.md)*

### Aperçu

LESOF Académie est une plateforme éducative modulaire conçue pour deux objectifs principaux :

* **Cours & Certification** — Les utilisateurs suivent des cours structurés composés de leçons. À la fin de chaque cours, ils passent une évaluation finale. En cas de réussite (score ≥ 80%), un certificat est automatiquement délivré.
* **Préparation aux Concours** — Les utilisateurs peuvent accéder à des concours autonomes sous forme de QCM pour se préparer aux examens externes. Ces concours ne délivrent pas de certificats — ils servent exclusivement d'outils d'entraînement et de préparation.

Les cours et les concours suivent un **modèle freemium** : certains contenus sont gratuits, tandis que l'accès premium nécessite un paiement en ligne ou un virement bancaire validé. Les administrateurs peuvent également accorder ou révoquer l'accès premium manuellement.

### Architecture

Le système utilise une architecture microservices derrière une API Gateway unique, soutenue par un traitement asynchrone en arrière-plan et un stockage distribué :

| Composant | Type | Responsabilité |
| --- | --- | --- |
| `api-gateway` | Service | Point d'entrée unique — validation JWT, routage des requêtes |
| `auth-service` | Service | Inscription, connexion, émission de JWT, gestion des sessions Redis |
| `user-service` | Service | Gestion des profils et des rôles utilisateurs |
| `course-service` | Service | Cours, leçons, inscriptions, évaluations, certificats |
| `contest-service` | Service | Concours QCM autonomes, tentatives, notation |
| `payment-service` | Service | Paiements en ligne (Stripe), virements bancaires, accès premium |
| `notification-service` | Service | Emails et alertes système internes |
| `media-server (SeaweedFS)` | Infra | Stockage compatible S3 (`weed-s3`), streaming vidéo et livraison d'actifs |
| `workers / schedulers` | Async | Consommation RabbitMQ, synchro de progression vidéo, tâches planifiées |

**Frontend :** Next.js 16 (App Router)

**Backend :** Laravel 12 (chaque service est une application indépendante)

**Base de données :** PostgreSQL (une base par service)

**Message Broker :** RabbitMQ

**Cache / Sessions :** Redis

### Prérequis

* Docker & Docker Compose
* Utilitaire `make`
* Privilèges root (requis une fois pour la résolution du domaine local / configuration hosts)

### Mise en Route

Nous utilisons un `Makefile` pour simplifier l'environnement de développement local.

> ⚠️ **Étape cruciale :** Vous devez configurer à la fois vos variables d'environnement et le routage de votre réseau local avant de démarrer les services, sinon les communications internes des microservices avec l'infrastructure de stockage échoueront.

```bash
# 1. Cloner le dépôt
git clone [https://github.com/OtmanSkoolution/LESOF_Academy.git](https://github.com/OtmanSkoolution/LESOF_Academy.git)
cd LESOF_Academy

# 2. Générer et configurer automatiquement tous les fichiers d'environnement locaux (.env)
make setup

# 3. Ajouter la correspondance de domaine 'weed-s3' requise dans votre fichier système /etc/hosts
sudo make setup-hosts

# 4. Lancer l'infrastructure et tous les microservices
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
* Point de terminaison S3 SeaweedFS : `http://weed-s3:8333` (Une fois le fichier hosts mis à jour)

### Structure du Projet

```text
LESOF_Academy/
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
├── .env.example             # Variables d'environnement locales par défaut (racine)
├── .env.prod.example        # Modèle de variables d'environnement pour la production (racine)
├── compose.yaml             # Topologie Docker de base
├── compose.override.yaml    # Surcharges pour le développement local
├── compose.prod.yaml        # Surcharges pour l'environnement de production
├── Makefile                 # Gestionnaire de tâches de développement
└── README.md

```

### Développement

Chaque service possède son propre pipeline CI dans `.github/workflows/`. Tous les pipelines doivent être valides avant toute fusion vers `main`.

Convention de branche : `feat/<nom-du-service>` par phase, fusionnée via Pull Request une fois que la CI est au vert.