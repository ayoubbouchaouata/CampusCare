# CampusCare

Plateforme de gestion des signalements et interventions d'un établissement universitaire.

## Architecture

- `backend/` : API REST Laravel + Sanctum.
- `frontend/` : interface React + Vite.
- `.github/workflows/ci.yml` : tests Laravel, lint et build React.

## Prérequis

- PHP 8.3 ou supérieur et Composer 2.
- Extensions PHP : `mbstring`, `dom`, `fileinfo`, `pdo_sqlite`, `xml`, `xmlwriter`.
- Node.js 22 et npm.
- Git.

## Installation locale (PowerShell / VS Code)

Ouvrir deux terminaux dans VS Code.

### Terminal 1 — Backend Laravel

```powershell
cd backend
Copy-Item .env.example .env
New-Item -ItemType File -Force database/database.sqlite
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API : `http://127.0.0.1:8000/api/v1`

### Terminal 2 — Frontend React

```powershell
cd frontend
Copy-Item .env.example .env
npm ci
npm run dev
```

Interface : `http://localhost:5173`

Le fichier `frontend/.env` doit contenir :

```dotenv
VITE_API_URL=http://127.0.0.1:8000/api/v1
```

Si le port du backend est différent, modifier cette URL. La configuration CORS est dans `backend/config/cors.php`.

## Comptes et rôles

L'inscription publique crée un compte `user`. Les rôles `admin`, `technical_agent` et `manager` sont initialisés par le seeder, mais les comptes du personnel doivent être créés/attribués par une personne autorisée depuis la base de données ou un futur écran d'administration. Ne jamais exposer de mot de passe administrateur dans Git.

## Fonctionnalités présentes

- Inscription, connexion et déconnexion avec Laravel Sanctum.
- Création de signalements avec catégorie, localisation et photos (max. 5, 5 Mo chacune).
- Consultation des signalements selon le rôle.
- Qualification, priorité et affectation par l'administrateur.
- Liste des affectations et saisie d'interventions par les agents.
- Historique des changements côté API et notifications.
- Confirmation de clôture par le demandeur après résolution.
- Tableau de bord et statistiques pour admin/manager.
- Gestion de création des catégories et services par l'administrateur.

## Contrôles qualité

```powershell
cd backend
php artisan test
```

```powershell
cd frontend
npm run lint
npm run build
```

## Workflow Git + Jira

1. Créer une branche par User Story, par exemple `CC-2-user-registration`.
2. Commencer les commits par la clé Jira, par exemple `CC-2: implement registration screen`.
3. Pousser la branche : `git push -u origin CC-2-user-registration`.
4. Ouvrir une Pull Request vers `main` et inclure `CC-2` dans son titre/description.
5. Attendre que GitHub Actions passe au vert avant le merge.
6. Vérifier dans Jira, section Development, que la branche, les commits et la Pull Request sont visibles.

Un `git push` ne change pas automatiquement le statut Jira. Les transitions de statut restent à faire dans le workflow Jira, sauf si une règle d'automatisation Jira est configurée.
