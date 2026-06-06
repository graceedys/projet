# Cour suprême – package fusionné Laravel + Vue + Nextcloud + Docker

Ce dépôt regroupe :
- le backend **Laravel API** pour le suivi des dossiers,
- le frontend **Vue 3 + Vite** intégré à Laravel,
- l’intégration documentaire **Nextcloud**,
- une orchestration **Docker Compose** avec MySQL, Redis, Nginx et Nextcloud.

## Ce que contient le package
- `app/`, `routes/`, `database/` : backend API Laravel
- `resources/js/` : frontend Vue 3
- `resources/views/app.blade.php` : shell SPA Laravel
- `docker-compose.yml` : stack complète
- `docker/php/` et `docker/nginx/` : images et configuration
- `config/nextcloud.php` : configuration de l’intégration Nextcloud
- `docs/` : architecture et modèle de données

## Services Docker
- **nginx** : application web Laravel/Vue sur `http://localhost:8080`
- **node** : Vite dev server sur `http://localhost:5173`
- **app** : PHP-FPM + Composer
- **db** : MySQL applicatif
- **redis** : cache et file d’attente
- **nextcloud** : gestion documentaire sur `http://localhost:8081`
- **nextcloud-db** : MariaDB de Nextcloud

## Démarrage rapide
1. Copier `.env.example` vers `.env` si nécessaire.
2. Lancer la stack :
   ```bash
   docker compose up -d --build
   ```
3. Installer les dépendances JS si le conteneur `node` n’est pas utilisé :
   ```bash
   docker compose exec node npm install
   ```
4. Dans le conteneur PHP :
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   ```
5. Ouvrir :
   - Application : `http://localhost:8080`
   - Nextcloud : `http://localhost:8081`

## Comptes initiaux recommandés
- Nextcloud admin : `admin / admin123456`
- Le backend Laravel n’embarque pas de compte administrateur par défaut ; créer un seeder selon vos utilisateurs métiers.

## Notes importantes
- Ce package est un **starter intégré**. Il regroupe les briques techniques et les endpoints déjà préparés pour le frontend.
- Les dépendances Laravel/Vue seront installées par Docker/Composer/NPM au démarrage.
- Les partages avancés Nextcloud, la signature électronique et l’authentification métier restent à finaliser selon votre politique de sécurité.
- Les formulaires sont conçus pour **privilégier la sélection de référentiels** au lieu de la saisie libre.

## Référentiels gérés
- chambres
- matières
- types de procédure
- utilisateurs
- greffiers
- juges
- demandeurs
- défendeurs
- avocats

## Intégration Nextcloud
L’application peut :
- créer automatiquement un dossier documentaire par affaire,
- enregistrer les liens documentaires Nextcloud,
- reprovisionner un espace documentaire pour un dossier,
- préparer la collaboration entre greffier, juge rapporteur et parquet.

## À finaliser ensuite
- seeders métiers complets
- authentification et permissions fines (Sanctum + policies)
- tests automatisés
- jobs d’arrière-plan pour notifications et synchronisation documentaire
- version de production Nginx/Vite build si vous passez en mode déployé
