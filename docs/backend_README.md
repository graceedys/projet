# Backend Laravel aligné sur le frontend Vue – Cour suprême

Ce package complète le frontend Vue déjà généré.
Il expose exactement les endpoints attendus par les écrans de :
- tableau de bord
- liste des dossiers
- création dossier
- fiche dossier
- référentiels : chambres, matières, types de procédure, greffiers, juges, demandeurs, défendeurs, avocats
- utilisateurs

## Endpoints fournis

### Dashboard
- `GET /api/dashboard/summary`

### Dossiers
- `GET /api/cases`
- `GET /api/cases/{id}`
- `POST /api/cases`
- `POST /api/cases/{id}/workflow`

### Référentiels
- `GET|POST|PUT|DELETE /api/chambers`
- `GET|POST|PUT|DELETE /api/legal-matters`
- `GET|POST|PUT|DELETE /api/procedure-types`
- `GET /api/clerks`
- `GET /api/judges`
- `GET|POST|PUT|DELETE /api/claimants`
- `GET|POST|PUT|DELETE /api/defendants`
- `GET|POST|PUT|DELETE /api/lawyers`
- `GET|POST|PUT|DELETE /api/users`

## Pré-requis Laravel
- PHP 8.2+
- Laravel 10 ou 11
- Sanctum
- Base MySQL ou PostgreSQL

## Fichiers principaux ajoutés / modifiés
- `routes/api.php`
- `app/Http/Controllers/Api/CaseController.php`
- `app/Http/Controllers/Api/CaseWorkflowController.php`
- `app/Http/Controllers/Api/DashboardController.php`
- `app/Http/Controllers/Api/ReferenceController.php`
- `app/Http/Controllers/Api/NextcloudController.php`
- `app/Http/Requests/StoreCaseRequest.php`
- `app/Http/Requests/WorkflowTransitionRequest.php`
- `app/Models/*`
- migrations complémentaires :
  - `2026_04_12_000014_alter_users_add_chamber_and_employee_number.php`
  - `2026_04_12_000015_alter_people_add_reference_category.php`

## Installation
1. Copier le contenu dans votre projet Laravel.
2. Vérifier que Sanctum est installé.
3. Exécuter :
   ```bash
   php artisan migrate
   ```
4. Configurer `config/nextcloud.php`
5. Protéger les routes API avec `auth:sanctum`

## Notes de conception
- Les référentiels sont privilégiés pour réduire la saisie libre.
- Les demandeurs, défendeurs et avocats sont stockés dans `people` avec `reference_category`.
- Les greffiers et juges sont des `users` filtrés par rôle.
- Le frontend attend des réponses JSON paginées ; ce backend renvoie des collections compatibles Laravel paginator.
- Le workflow avance automatiquement à l’étape suivante si `to_status` n’est pas transmis.

## Ajustements recommandés avant production
- ajouter politiques/permissions fines
- ajouter tests PHPUnit/Pest
- ajouter Spatie Permission si vous voulez un RBAC avancé
- ajouter seeders complets des profils, magistrats, greffiers et référentiels
- brancher la création réelle de partage Nextcloud public/interne selon votre politique de sécurité
