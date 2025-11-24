# 📋 Résumé - Déploiement VPS et Push GitHub

## ✅ Fichiers créés

### 📚 Documentation
- **`GUIDE_DEPLOIEMENT_VPS.md`** - Guide complet de déploiement étape par étape
- **`QUICK_START.md`** - Guide de démarrage rapide
- **`README.md`** - Documentation principale du projet
- **`DEPLOIEMENT_RESUME.md`** - Ce fichier (résumé)

### 🔧 Scripts d'automatisation
- **`setup-vps.sh`** - Installation initiale du VPS (PHP, MySQL, Nginx, Node.js)
- **`deploy.sh`** - Script de déploiement automatique (mises à jour)
- **`push-to-github.sh`** - Script pour pousser le code sur GitHub

### ⚙️ Configuration
- **`nginx/colivup-api.conf`** - Configuration Nginx pour l'API Symfony
- **`nginx/colivup-frontend.conf`** - Configuration Nginx pour le frontend Angular
- **`backend/env.example.txt`** - Exemple de configuration .env
- **`.gitignore`** - Fichiers à ignorer par Git (mis à jour)

---

## 🚀 Étapes pour pousser sur GitHub

### Option 1 : Utiliser le script automatique

```bash
./push-to-github.sh
```

### Option 2 : Commandes manuelles

```bash
# Ajouter tous les fichiers
git add .

# Créer un commit
git commit -m "Initial commit - Coliv'up project avec scripts de déploiement"

# Pousser vers GitHub
git push -u origin main
```

**Note** : Le remote GitHub est déjà configuré sur `https://github.com/Flixbad/coliv-up.git`

---

## 🖥️ Déploiement sur VPS Hostinger

### Étape 1 : Installation initiale (sur le VPS)

```bash
# Télécharger et exécuter le script d'installation
wget https://raw.githubusercontent.com/Flixbad/coliv-up/main/setup-vps.sh
chmod +x setup-vps.sh
./setup-vps.sh
```

### Étape 2 : Configuration de la base de données

```bash
sudo mysql_secure_installation
sudo mysql -u root -p
```

Dans MySQL :
```sql
CREATE DATABASE colivup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'colivup_user'@'localhost' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE';
GRANT ALL PRIVILEGES ON colivup.* TO 'colivup_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Étape 3 : Déploiement de l'application

```bash
# Cloner le dépôt
cd /var/www
sudo git clone https://github.com/Flixbad/coliv-up.git colivup
sudo chown -R $USER:$USER colivup
cd colivup

# Backend
cd backend
composer install --no-dev --optimize-autoloader
cp env.example.txt .env.production
nano .env.production  # Configurez DATABASE_URL, JWT, MAILER_DSN

# Générer les clés JWT
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout

# Migrations
php bin/console doctrine:migrations:migrate --no-interaction

# Frontend
cd ../frontend
npm install
nano src/environments/environment.prod.ts  # Configurez apiUrl
npm run build

# Permissions
cd ..
sudo chown -R www-data:www-data backend/var/ backend/public/uploads/
sudo chmod -R 755 backend/var/ backend/public/uploads/
```

### Étape 4 : Configuration Nginx

```bash
# Copier les configurations
sudo cp nginx/colivup-api.conf /etc/nginx/sites-available/
sudo cp nginx/colivup-frontend.conf /etc/nginx/sites-available/

# Modifier les server_name dans les fichiers
sudo nano /etc/nginx/sites-available/colivup-api.conf
sudo nano /etc/nginx/sites-available/colivup-frontend.conf

# Activer les sites
sudo ln -s /etc/nginx/sites-available/colivup-api /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/colivup-frontend /etc/nginx/sites-enabled/

# Tester et recharger
sudo nginx -t
sudo systemctl reload nginx
```

### Étape 5 : SSL (optionnel mais recommandé)

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d votre-domaine.com -d www.votre-domaine.com
sudo certbot --nginx -d api.votre-domaine.com
```

---

## 🔄 Mises à jour futures

Pour mettre à jour l'application après le déploiement initial :

```bash
cd /var/www/colivup
./deploy.sh
```

Le script va automatiquement :
- ✅ Récupérer les dernières modifications depuis GitHub
- ✅ Mettre à jour les dépendances (Composer et npm)
- ✅ Exécuter les migrations
- ✅ Rebuild le frontend
- ✅ Redémarrer les services (Nginx, PHP-FPM)

---

## 📝 Configuration importante

### Backend (.env.production)

```env
APP_ENV=prod
APP_SECRET=GENERER_AVEC_openssl_rand_-hex_32
DATABASE_URL="mysql://colivup_user:PASSWORD@127.0.0.1:3306/colivup?serverVersion=mariadb-10.11&charset=utf8mb4"
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=VOTRE_PASSPHRASE
MAILER_DSN=smtp://user:pass@smtp.example.com:587
CORS_ALLOW_ORIGIN=https://votre-domaine.com
```

### Frontend (environment.prod.ts)

```typescript
export const environment = {
  production: true,
  apiUrl: 'https://api.votre-domaine.com/api'
};
```

### Nginx

- Modifiez `server_name` dans les deux fichiers de configuration
- Remplacez `votre-domaine.com` par votre domaine réel ou IP

---

## ✅ Checklist de déploiement

- [ ] Push du code sur GitHub
- [ ] Installation des dépendances système sur le VPS
- [ ] Configuration de MariaDB (base de données + utilisateur)
- [ ] Clonage du dépôt sur le VPS
- [ ] Configuration du backend (.env.production)
- [ ] Génération des clés JWT
- [ ] Exécution des migrations
- [ ] Configuration du frontend (environment.prod.ts)
- [ ] Build du frontend
- [ ] Configuration Nginx
- [ ] Configuration des permissions
- [ ] Test de l'application
- [ ] Installation SSL (optionnel)

---

## 🆘 En cas de problème

1. **Vérifiez les logs** :
   ```bash
   sudo tail -f /var/log/nginx/colivup-api-error.log
   sudo tail -f /var/log/nginx/colivup-frontend-error.log
   tail -f /var/www/colivup/backend/var/log/prod.log
   ```

2. **Vérifiez les services** :
   ```bash
   sudo systemctl status nginx
   sudo systemctl status php8.2-fpm
   sudo systemctl status mariadb
   ```

3. **Vérifiez les permissions** :
   ```bash
   ls -la /var/www/colivup/backend/var/
   ls -la /var/www/colivup/backend/public/uploads/
   ```

---

**Bon déploiement ! 🚀**

Pour plus de détails, consultez `GUIDE_DEPLOIEMENT_VPS.md`

