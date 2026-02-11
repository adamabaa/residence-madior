# Résidence Madior — Déploiement

Préparer le frontend pour Vercel et héberger le backend PHP séparément.

- Frontend: contenu statique (`index.html`, `css/`, `js/`, `images/`) — idéal pour Vercel.
- Backend: `php/process_reservation.php` nécessite un hôte PHP + mail ou service SMTP (Render, DigitalOcean App Platform, etc.).

Étapes rapides:

1. Initialiser un dépôt Git local:

```bash
git init
git add .
git commit -m "Prépare frontend pour Vercel: API_URL config"
```

2. Créer un dépôt distant (GitHub) et pousser.

3. Déployer le frontend sur Vercel (connecter le repo GitHub) — le site sera servi en HTTPS.

4. Provisionner le backend PHP (ex: Render) et obtenir l'URL publique du script `process_reservation.php`.

5. Mettre à jour `js/config.js` en remplaçant `API_URL` par l'URL fournie du backend.

6. Tester le formulaire sur le site Vercel — les requêtes POST iront vers ton backend.

Option avancée: réécrire l'API en Node/Serverless pour tout héberger sur Vercel.
