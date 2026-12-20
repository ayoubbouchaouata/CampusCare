# CampusCare Frontend

Interface React + Vite pour l'API Laravel CampusCare.

## Démarrage

```bash
npm install
copy .env.example .env
npm run dev
```

L'API Laravel doit être démarrée sur `http://127.0.0.1:8000`. Modifiez `VITE_API_URL` dans `.env` si nécessaire.

## Vérifications

```bash
npm run lint
npm run build
```

L'authentification utilise Laravel Sanctum avec un Bearer token stocké dans `localStorage`. Pour un déploiement réel, configurez HTTPS, une politique de stockage de jeton adaptée et les comptes/rôles côté serveur.
