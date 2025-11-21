# 🚀 Guide de Déploiement sur VPS Hostinger (Debian 13)

## 📋 Prérequis

- VPS Hostinger avec Debian 13
- Accès SSH au serveur
- Domaine configuré (optionnel mais recommandé)

---

## 🔧 ÉTAPE 1 : Préparation du Serveur

### 1.1 Connexion SSH

```bash
ssh root@votre-ip-vps
# ou
ssh utilisateur@votre-ip-vps
```

### 1.2 Mise à jour du système

```bash
sudo apt update && sudo apt upgrade -y
```

### 1.3 Installation des dépendances

```bash
# Installation des outils de base
sudo apt install -y curl wget git unzip apt-transport-https ca-certificates gnupg lsb-release

# Ajout du dépôt Sury pour PHP 8.2 (nécessaire pour Debian 13)
curl -fsSL https://packages.sury.org/php/apt.gpg | sudo gpg --dearmor -o /usr/share/keyrings/deb.sury.org-php.gpg
echo "deb [signed-by=/usr/share/keyrings/deb.sury.org-php.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" | sudo tee /etc/apt/sources.list.d/sury-php.list

# Mise à jour des dépôts
sudo apt update

# Installation de PHP 8.2+ (Symfony 7.1 nécessite PHP 8.2+)
sudo apt install -y php8.2 php8.2-cli php8.2-fpm php8.2-mysql php8.2-xml \
    php8.2-mbstring php8.2-curl php8.2-zip php8.2-gd php8.2-intl php8.2-bcmath

# Installation de Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer

# Installation de Node.js 20+ (pour Angular)
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# Installation de Nginx
sudo apt install -y nginx

# Installation de MySQL
# ⚠️ NOTE: Sur Debian 13, MySQL n'est pas dans les dépôts par défaut
# Option 1 : Utiliser MariaDB (100% compatible MySQL, recommandé)
sudo apt install -y mariadb-server mariadb-client

# Option 2 : Installer MySQL Oracle (plus complexe)
# Si vous préférez vraiment MySQL Oracle, décommentez les lignes suivantes :
# wget https://dev.mysql.com/get/mysql-apt-config_0.8.29-1_all.deb
# sudo dpkg -i mysql-apt-config_0.8.29-1_all.deb
# sudo apt update
# sudo apt install -y mysql-server mysql-client

# Installation de Certbot pour SSL
sudo apt install -y certbot python3-certbot-nginx
```

### 1.4 Configuration de la base de données

```bash
# Vérifier que MariaDB est démarré
sudo systemctl status mariadb
sudo systemctl enable mariadb

# Connexion à MariaDB (sans mot de passe par défaut sur Debian)
sudo mysql -u root

# Dans MySQL/MariaDB, exécutez ces commandes pour sécuriser :
# 1. Définir un mot de passe root (remplacez 'VOTRE_MOT_DE_PASSE_ROOT' par un mot de passe fort)
ALTER USER 'root'@'localhost' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE_ROOT';

# 2. Supprimer les utilisateurs anonymes
DELETE FROM mysql.user WHERE User='';

# 3. Désactiver la connexion root à distance
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');

# 4. Supprimer la base de données test
DROP DATABASE IF EXISTS test;
DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';

# 5. Recharger les privilèges
FLUSH PRIVILEGES;

# 6. Créer la base de données et l'utilisateur pour l'application
CREATE DATABASE colivup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'flixbad'@'localhost' IDENTIFIED BY 'fluxbad-69009695869';
GRANT ALL PRIVILEGES ON colivup.* TO 'flixbad'@'localhost';
FLUSH PRIVILEGES;

# 7. Vérifier
SHOW DATABASES;
SELECT User, Host FROM mysql.user;

# 8. Quitter
EXIT;
```

**💡 Note :** Si `mysql_secure_installation` n'est pas disponible, les commandes ci-dessus font la même chose manuellement.

**💡 Note importante :** 
- MariaDB est 100% compatible avec MySQL
- Les commandes et la syntaxe SQL sont identiques
- Symfony fonctionne parfaitement avec MariaDB
- Si vous utilisez MariaDB, le `serverVersion` dans DATABASE_URL peut rester `8.0` ou utiliser `mariadb-10.11`

---

## 📦 ÉTAPE 2 : Déploiement du Backend Symfony

### 2.1 Création du répertoire

```bash
sudo mkdir -p /var/www/colivup
sudo chown -R $USER:$USER /var/www/colivup
cd /var/www/colivup
```

### 2.2 Upload du code backend

**Option A : Via Git (recommandé)**

```bash
# Si vous avez un dépôt Git
git clone https://votre-repo.git backend
cd backend
```

**Option B : Via SCP (depuis votre machine locale)**

```bash
# Depuis votre machine locale
scp -r backend/ utilisateur@votre-ip:/var/www/colivup/
```

**Option C : Via rsync (depuis votre machine locale)**

```bash
# Depuis votre machine locale
rsync -avz --exclude 'var/' --exclude 'node_modules/' \
  backend/ utilisateur@votre-ip:/var/www/colivup/backend/
```

### 2.3 Configuration du backend

```bash
cd /var/www/colivup/backend

# Installation des dépendances
composer install --no-dev --optimize-autoloader

# Configuration des permissions
sudo chown -R www-data:www-data var/
sudo chmod -R 755 var/

# Création du fichier .env.prod
cp .env .env.prod
nano .env.prod
```

**Configuration du fichier `.env.prod` :**

```env
APP_ENV=prod
APP_SECRET=votre_secret_aleatoire_32_caracteres

# Si vous utilisez MariaDB (recommandé sur Debian 13)
DATABASE_URL="mysql://flixbad:fluxbad-69009695869@127.0.0.1:3306/colivup?serverVersion=mariadb-10.11&charset=utf8mb4"

# Si vous utilisez MySQL Oracle
# DATABASE_URL="mysql://flixbad:fluxbad-69009695869@127.0.0.1:3306/colivup?serverVersion=8.0&charset=utf8mb4"

# JWT
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=votre_passphrase_jwt

# Mailer (configurez selon votre besoin)
MAILER_DSN=smtp://votre-smtp:port
MAILER_FROM_EMAIL=noreply@votre-domaine.com
MAILER_FROM_NAME="Coliv'up"

# Upload
UPLOAD_DIR=%kernel.project_dir%/public/uploads
```

### 2.4 Génération des clés JWT

```bash
# Création du répertoire
mkdir -p config/jwt

# Génération des clés (remplacez la passphrase)
php bin/console lexik:jwt:generate-keypair --skip-if-exists
```

### 2.5 Configuration de la base de données

```bash
# Exécution des migrations
php bin/console doctrine:migrations:migrate --no-interaction

# Chargement des fixtures (optionnel)
php bin/console doctrine:fixtures:load --no-interaction
```

### 2.6 Optimisation pour la production

```bash
# Cache Symfony
php bin/console cache:clear --env=prod
php bin/console cache:warmup --env=prod

# Optimisation Composer
composer dump-autoload --optimize --classmap-authoritative
```

---

## 🎨 ÉTAPE 3 : Déploiement du Frontend Angular

### 3.1 Build de l'application Angular

**Sur votre machine locale :**

```bash
cd frontend
npm install
npm run build -- --configuration production
```

### 3.2 Upload du build

```bash
# Depuis votre machine locale
rsync -avz --delete frontend/dist/frontend/browser/ \
  utilisateur@votre-ip:/var/www/colivup/frontend/
```

**Ou sur le serveur :**

```bash
# Si vous avez uploadé le code source
cd /var/www/colivup/frontend
npm install
npm run build -- --configuration production
```

### 3.3 Configuration de l'environnement

```bash
# Créer le fichier de configuration de production
cd /var/www/colivup/frontend/src/environments
nano environment.prod.ts
```

**Contenu de `environment.prod.ts` :**

```typescript
export const environment = {
  production: true,
  apiUrl: 'https://votre-domaine.com/api' // Remplacez par votre domaine
};
```

---

## 🌐 ÉTAPE 4 : Configuration Nginx

### 4.1 Configuration du backend (API)

```bash
sudo nano /etc/nginx/sites-available/colivup-api
```

**Contenu :**

```nginx
server {
    listen 80;
    server_name api.votre-domaine.com; # ou votre-ip

    root /var/www/colivup/backend/public;
    index index.php;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        internal;
    }

    location ~ \.php$ {
        return 404;
    }

    # Uploads
    location /uploads {
        alias /var/www/colivup/backend/public/uploads;
        expires 30d;
        add_header Cache-Control "public, immutable";
    }

    # Sécurité
    location ~ /\. {
        deny all;
    }
}
```

### 4.2 Configuration du frontend

```bash
sudo nano /etc/nginx/sites-available/colivup-frontend
```

**Contenu :**

```nginx
server {
    listen 80;
    server_name votre-domaine.com www.votre-domaine.com; # ou votre-ip

    root /var/www/colivup/frontend/dist/frontend/browser;
    index index.html;

    # Gzip
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;

    # Cache statique
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Angular routing
    location / {
        try_files $uri $uri/ /index.html;
    }

    # API proxy (optionnel, si vous voulez éviter CORS)
    location /api {
        proxy_pass http://127.0.0.1:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    # Sécurité
    location ~ /\. {
        deny all;
    }
}
```

### 4.3 Activation des sites

```bash
# Création des liens symboliques
sudo ln -s /etc/nginx/sites-available/colivup-api /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/colivup-frontend /etc/nginx/sites-enabled/

# Suppression de la config par défaut
sudo rm /etc/nginx/sites-enabled/default

# Test de la configuration
sudo nginx -t

# Redémarrage de Nginx
sudo systemctl restart nginx
sudo systemctl enable nginx
```

---

## 🔒 ÉTAPE 5 : Configuration SSL (HTTPS)

### 5.1 Installation de Certbot

```bash
# Certbot est déjà installé à l'étape 1.3
# Génération des certificats SSL
sudo certbot --nginx -d votre-domaine.com -d www.votre-domaine.com
sudo certbot --nginx -d api.votre-domaine.com
```

### 5.2 Renouvellement automatique

```bash
# Vérification du renouvellement automatique
sudo certbot renew --dry-run
```

---

## ⚙️ ÉTAPE 6 : Configuration PHP-FPM

### 6.1 Optimisation PHP-FPM

```bash
sudo nano /etc/php/8.2/fpm/php.ini
```

**Modifications recommandées :**

```ini
memory_limit = 256M
upload_max_filesize = 32M
post_max_size = 32M
max_execution_time = 300
date.timezone = Europe/Paris
```

### 6.2 Configuration du pool PHP-FPM

```bash
sudo nano /etc/php/8.2/fpm/pool.d/www.conf
```

**Ajuster selon vos besoins :**

```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 20
```

### 6.3 Redémarrage PHP-FPM

```bash
sudo systemctl restart php8.2-fpm
sudo systemctl enable php8.2-fpm
```

---

## 🔥 ÉTAPE 7 : Configuration du Firewall

### 7.1 Configuration UFW

```bash
# Installation de UFW
sudo apt install -y ufw

# Configuration des règles
sudo ufw allow 22/tcp    # SSH
sudo ufw allow 80/tcp    # HTTP
sudo ufw allow 443/tcp   # HTTPS

# Activation du firewall
sudo ufw enable
sudo ufw status
```

---

## 📝 ÉTAPE 8 : Variables d'Environnement

### 8.1 Fichier .env.prod sur le serveur

Assurez-vous que toutes les variables sont correctement configurées :

```env
APP_ENV=prod
APP_SECRET=... # Généré avec : openssl rand -hex 32

DATABASE_URL="mysql://colivup_user:password@127.0.0.1:3306/colivup?serverVersion=mariadb-10.11&charset=utf8mb4"

JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=...

MAILER_DSN=smtp://smtp.hostinger.com:587
MAILER_FROM_EMAIL=noreply@votre-domaine.com
MAILER_FROM_NAME="Coliv'up"
```

---

## 🚀 ÉTAPE 9 : Démarrage des Services

### 9.1 Vérification des services

```bash
# Vérifier que tous les services sont actifs
sudo systemctl status nginx
sudo systemctl status php8.2-fpm
sudo systemctl status mariadb
```

### 9.2 Test de l'API

```bash
# Test depuis le serveur
curl http://localhost/api/properties

# Test depuis l'extérieur (remplacez par votre IP/domaine)
curl https://api.votre-domaine.com/api/properties
```

---

## 🔧 ÉTAPE 10 : Maintenance et Monitoring

### 10.1 Logs

```bash
# Logs Nginx
sudo tail -f /var/log/nginx/error.log
sudo tail -f /var/log/nginx/access.log

# Logs PHP-FPM
sudo tail -f /var/log/php8.2-fpm.log

# Logs Symfony
tail -f /var/www/colivup/backend/var/log/prod.log
```

### 10.2 Sauvegarde de la base de données

```bash
# Script de sauvegarde (à mettre dans crontab)
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u colivup_user -p'VOTRE_MOT_DE_PASSE' colivup > /backup/colivup_$DATE.sql
```

### 10.3 Mise à jour du code

```bash
# Backend
cd /var/www/colivup/backend
git pull  # ou uploader les nouveaux fichiers
composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear --env=prod
php bin/console cache:warmup --env=prod

# Frontend
cd /var/www/colivup/frontend
npm install
npm run build -- --configuration production
sudo systemctl reload nginx
```

---

## ✅ Checklist de Déploiement

- [ ] Serveur mis à jour
- [ ] PHP 8.2+ installé
- [ ] Node.js 20+ installé
- [ ] Composer installé
- [ ] Nginx installé et configuré
- [ ] MySQL installé et base créée
- [ ] Backend uploadé et configuré
- [ ] Frontend buildé et uploadé
- [ ] Variables d'environnement configurées
- [ ] Clés JWT générées
- [ ] Migrations exécutées
- [ ] SSL configuré (Certbot)
- [ ] Firewall configuré
- [ ] Services démarrés
- [ ] Tests de fonctionnement

---

## 🆘 Dépannage

### Problème : Erreur 502 Bad Gateway

```bash
# Vérifier PHP-FPM
sudo systemctl status php8.2-fpm
sudo systemctl restart php8.2-fpm

# Vérifier les permissions
sudo chown -R www-data:www-data /var/www/colivup/backend/var/
```

### Problème : Erreur de permissions

```bash
# Corriger les permissions
sudo chown -R www-data:www-data /var/www/colivup/
sudo chmod -R 755 /var/www/colivup/
sudo chmod -R 775 /var/www/colivup/backend/var/
```

### Problème : Base de données inaccessible

```bash
# Vérifier MySQL
sudo systemctl status mariadb
sudo mysql -u colivup_user -p colivup
```

---

## 📞 Support

En cas de problème, vérifiez :
1. Les logs Nginx : `/var/log/nginx/error.log`
2. Les logs Symfony : `/var/www/colivup/backend/var/log/prod.log`
3. Les logs PHP-FPM : `/var/log/php8.2-fpm.log`
4. Le statut des services : `sudo systemctl status <service>`

