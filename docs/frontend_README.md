# Frontend Laravel + Vue - Cour suprême

Ce module fournit une base de frontend Vue 3 à intégrer dans une application Laravel pour le suivi des dossiers.

## Écrans inclus
- Tableau de bord
- Liste des dossiers
- Création d'un dossier avec formulaires guidés par sélection
- Détail d'un dossier avec workflow et documents Nextcloud
- Gestion des référentiels : greffiers, juges, demandeurs, défendeurs, matières, chambres, types de procédure
- Liste des utilisateurs

## Principe UX retenu
La saisie libre est limitée autant que possible.
Les formulaires utilisent en priorité des listes de sélection et des référentiels afin de réduire les erreurs de saisie.

## Installation
1. Copier le contenu dans votre projet Laravel.
2. Installer les dépendances :
   ```bash
   npm install
   ```
3. Compiler :
   ```bash
   npm run dev
   ```
4. Déclarer une route web Laravel pointant vers `resources/views/app.blade.php`.

Exemple :
```php
Route::view('/{any?}', 'app')->where('any', '.*');
```

## Endpoints API attendus
Le frontend attend des endpoints JSON de type REST.

### Dashboard
- `GET /api/dashboard/summary`

### Dossiers
- `GET /api/cases`
- `GET /api/cases/{id}`
- `POST /api/cases`
- `POST /api/cases/{id}/workflow`

### Référentiels
- `GET /api/chambers`
- `GET /api/legal-matters`
- `GET /api/procedure-types`
- `GET /api/clerks`
- `GET /api/judges`
- `GET /api/claimants`
- `GET /api/defendants`
- `GET /api/lawyers`
- `GET /api/users`

avec pour les écrans d'administration :
- `POST /api/{resource}`
- `PUT /api/{resource}/{id}`
- `DELETE /api/{resource}/{id}`

## Format de réponse recommandé
```json
{
  "data": [
    {
      "id": 1,
      "name": "Chambre civile 1"
    }
  ]
}
```

## Champs attendus pour les sélecteurs
### Juges / Greffiers / Avocats
- `id`
- `full_name`
- `email`
- `phone`
- `current_chamber_name` si utile

### Demandeurs / Défendeurs
- `id`
- `full_name`
- `address`
- `email`
- `phone`

### Matières / Chambres / Types de procédure
- `id`
- `code`
- `name`
- `description`

## Recommandations backend
- Ajouter pagination + filtre `search`
- Ajouter ordre alphabétique pour tous les référentiels
- Précharger les relations des dossiers pour éviter les requêtes N+1
- Exposer des labels déjà formatés pour le workflow

## Composants réutilisables
- `SearchSelect.vue` : sélection assistée avec recherche
- `DataTable.vue` : tableau simple et réutilisable
- `ReferenceFormModal.vue` : formulaire CRUD pour référentiels

## Améliorations possibles
- remplacement de `SearchSelect` par un composant async plus avancé
- ajout de validation avec `vee-validate`
- ajout de notifications globales
- ajout de vues spécifiques pour parquet, audiences et signatures
