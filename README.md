# 🏠 Coliv'up - Plateforme de Coliving

Plateforme web complète pour la gestion de coliving, développée avec Symfony 7.1 (backend) et Angular 20 (frontend).

## 🚀 Technologies

- **Backend**: Symfony 7.1, PHP 8.2, MySQL/MariaDB
- **Frontend**: Angular 20, TypeScript, Tailwind CSS
- **Authentification**: JWT (Lexik JWT Bundle)
- **API**: API Platform
- **Email**: Symfony Mailer
- **Carte**: Leaflet

## 📋 Fonctionnalités

- ✅ Authentification JWT (locataire, propriétaire, admin)
- ✅ Gestion des propriétés et unités
- ✅ Système de réservation
- ✅ Messagerie entre utilisateurs
- ✅ Notifications en temps réel
- ✅ Système d'avis et commentaires
- ✅ Favoris et comparaison
- ✅ Upload d'images
- ✅ Géocodage automatique
- ✅ Emails automatiques (bienvenue, notifications, réservations)

## 🔧 Installation locale

### Prérequis
- PHP 8.2+
- Composer
- Node.js 20+
- MySQL/MariaDB

### Backend

```bash
cd backend
composer install
cp .env .env.local
# Configurez votre .env.local avec DATABASE_URL, JWT_SECRET, etc.
php bin/console doctrine:migrations:migrate
php bin/console cache:clear
php -S 127.0.0.1:8000 -t public
```

### Frontend

```bash
cd frontend
npm install
npm start
```

L'application sera accessible sur `http://localhost:4200`

## 🚀 Déploiement VPS

Voir le guide complet : [GUIDE_DEPLOIEMENT_VPS.md](GUIDE_DEPLOIEMENT_VPS.md)

### Scripts disponibles

- `setup-vps.sh` - Installation initiale du VPS
- `deploy.sh` - Script de déploiement automatique

## 📁 Structure du projet

```
.
├── backend/          # API Symfony
│   ├── src/
│   │   ├── Controller/
│   │   ├── Entity/
│   │   ├── Service/
│   │   └── ...
│   └── public/
├── frontend/         # Application Angular
│   ├── src/
│   │   ├── app/
│   │   │   ├── core/
│   │   │   ├── features/
│   │   │   └── shared/
│   │   └── ...
│   └── dist/
└── nginx/            # Configurations Nginx
```

## 🔐 Configuration

### Variables d'environnement backend (.env)

```env
APP_ENV=prod
APP_SECRET=...
DATABASE_URL="mysql://user:pass@127.0.0.1:3306/colivup?serverVersion=8.0&charset=utf8mb4"
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=...
MAILER_DSN=smtp://...
```

### Variables d'environnement frontend

Modifiez `src/environments/environment.prod.ts` :

```typescript
export const environment = {
  production: true,
  apiUrl: 'https://api.votre-domaine.com/api'
};
```

## 📝 License

Propriétaire

## 👤 Auteur

Flixbad

---

**Dépôt GitHub**: https://github.com/Flixbad/coliv-up.git

