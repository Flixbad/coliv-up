# 🚀 Guide de Déploiement - VPS Hostinger

## 📋 Prérequis

- VPS Hostinger avec accès SSH
- Debian 13 (ou Ubuntu 22.04+)
- Accès root ou utilisateur avec sudo
- Domaine configuré (optionnel mais recommandé)

---

## 🔧 Étape 1 : Préparation du VPS

### 1.1 Connexion SSH
```bash
ssh root@VOTRE_IP_VPS
# ou
ssh utilisateur@VOTRE_IP_VPS
```

### 1.2 Mise à jour du système
```bash
sudo apt update && sudo apt upgrade -y
```

### 1.3 Installation des dépendances de base
```bash
sudo apt install -y curl wget git unzip software-properties-common
```

---

## 🐘 Étape 2 : Installation de PHP 8.2

### 2.1 Ajout du dépôt Sury
```bash
sudo apt install -y lsb-release ca-certificates apt-transport-https
sudo wget -O /etc/apt/trusted.gpg.d/php.gpg https://packages.sury.org/php/apt.gpg
echo "deb https://packages.sury.org/php/ $(lsb_release -sc) main" | sudo tee /etc/apt/sources.list.d/php.list
sudo apt update
```

### 2.2 Installation de PHP et extensions
```bash
sudo apt install -y php8.2 php8.2-cli php8.2-fpm php8.2-common php8.2-mysql php8.2-zip \
    php8.2-gd php8.2-mbstring php8.2-curl php8.2-xml php8.2-bcmath php8.2-intl
```

### 2.3 Vérification
```bash
php -v
```

---

## 🗄️ Étape 3 : Installation de MySQL/MariaDB

### 3.1 Installation de MariaDB
```bash
sudo apt install -y mariadb-server mariadb-client
sudo systemctl start mariadb
sudo systemctl enable mariadb
```

### 3.2 Sécurisation de MariaDB
```bash
sudo mysql_secure_installation
```

### 3.3 Création de la base de données
```bash
sudo mysql -u root -p
```

Dans MySQL :
```sql
CREATE DATABASE colivup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'colivup_user'@'localhost' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE_SECURISE';
GRANT ALL PRIVILEGES ON colivup.* TO 'colivup_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

---

## 📦 Étape 4 : Installation de Composer

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer
composer --version
```

---

## 🌐 Étape 5 : Installation de Nginx

```bash
sudo apt install -y nginx
sudo systemctl start nginx
sudo systemctl enable nginx
```

---

## 📥 Étape 6 : Installation de Node.js et npm

```bash
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
node -v
npm -v
```

---

## 📂 Étape 7 : Déploiement de l'application

### 7.1 Création du répertoire
```bash
sudo mkdir -p /var/www/colivup
sudo chown -R $USER:$USER /var/www/colivup
cd /var/www/colivup
```

### 7.2 Clonage du dépôt Git
```bash
git clone https://github.com/Flixbad/coliv-up.git .
```

### 7.3 Configuration du backend Symfony

```bash
cd backend

# Installation des dépendances
composer install --no-dev --optimize-autoloader

# Création du fichier .env pour production
cp .env .env.production
nano .env.production
```

**Configuration .env.production :**
```env
APP_ENV=prod
APP_SECRET=VOTRE_SECRET_GENERE_ALEATOIREMENT

DATABASE_URL="mysql://colivup_user:VOTRE_MOT_DE_PASSE@127.0.0.1:3306/colivup?serverVersion=mariadb-10.11&charset=utf8mb4"

# JWT
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=VOTRE_PASSPHRASE_JWT

# Mailer (remplacez par vos paramètres SMTP)
MAILER_DSN=smtp://user:pass@smtp.example.com:587

# CORS (remplacez par votre domaine)
CORS_ALLOW_ORIGIN=https://votre-domaine.com
```

### 7.4 Génération des clés JWT
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

### 7.5 Exécution des migrations
```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

### 7.6 Optimisation du cache
```bash
php bin/console cache:clear --env=prod
php bin/console cache:warmup --env=prod
```

### 7.7 Configuration des permissions
```bash
sudo chown -R www-data:www-data var/
sudo chmod -R 755 var/
sudo chown -R www-data:www-data public/uploads/
sudo chmod -R 755 public/uploads/
```

### 7.8 Configuration du frontend Angular

```bash
cd ../frontend

# Installation des dépendances
npm install

# Mise à jour de l'URL API dans environment.prod.ts
nano src/environments/environment.prod.ts
```

**Configuration environment.prod.ts :**
```typescript
export const environment = {
  production: true,
  apiUrl: 'https://api.votre-domaine.com/api'
};
```

### 7.9 Build de production Angular
```bash
npm run build
```

Le build sera dans `dist/frontend/`

---

## ⚙️ Étape 8 : Configuration Nginx

### 8.1 Configuration pour le backend Symfony

```bash
sudo nano /etc/nginx/sites-available/colivup-api
```

**Contenu :**
```nginx
server {
    listen 80;
    server_name api.votre-domaine.com;  # ou votre IP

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
    client_max_body_size 32M;

    # Logs
    access_log /var/log/nginx/colivup-api-access.log;
    error_log /var/log/nginx/colivup-api-error.log;
}
```

### 8.2 Configuration pour le frontend Angular

```bash
sudo nano /etc/nginx/sites-available/colivup-frontend
```

**Contenu :**
```nginx
server {
    listen 80;
    server_name votre-domaine.com www.votre-domaine.com;  # ou votre IP

    root /var/www/colivup/frontend/dist/frontend/browser;
    index index.html;

    location / {
        try_files $uri $uri/ /index.html;
    }

    # Cache des assets statiques
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Logs
    access_log /var/log/nginx/colivup-frontend-access.log;
    error_log /var/log/nginx/colivup-frontend-error.log;
}
```

### 8.3 Activation des sites
```bash
sudo ln -s /etc/nginx/sites-available/colivup-api /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/colivup-frontend /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 🔒 Étape 9 : Configuration SSL avec Let's Encrypt (Optionnel mais recommandé)

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d votre-domaine.com -d www.votre-domaine.com
sudo certbot --nginx -d api.votre-domaine.com
```

---

## 🔄 Étape 10 : Script de déploiement automatique

Créez un script pour faciliter les mises à jour :

```bash
nano /var/www/colivup/deploy.sh
```

Voir le fichier `deploy.sh` dans ce dépôt.

---

## ✅ Vérification

1. **Backend API** : `https://api.votre-domaine.com/api` ou `http://VOTRE_IP/api`
2. **Frontend** : `https://votre-domaine.com` ou `http://VOTRE_IP`

---

## 🛠️ Commandes utiles

### Redémarrer les services
```bash
sudo systemctl restart nginx
sudo systemctl restart php8.2-fpm
sudo systemctl restart mariadb
```

### Voir les logs
```bash
# Logs Nginx
sudo tail -f /var/log/nginx/colivup-api-error.log
sudo tail -f /var/log/nginx/colivup-frontend-error.log

# Logs Symfony
tail -f /var/www/colivup/backend/var/log/prod.log

# Logs PHP-FPM
sudo tail -f /var/log/php8.2-fpm.log
```

### Mettre à jour l'application
```bash
cd /var/www/colivup
git pull
cd backend
composer install --no-dev --optimize-autoloader
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console cache:clear --env=prod
cd ../frontend
npm install
npm run build
sudo systemctl reload nginx
```

---

## 🔐 Sécurité

1. **Firewall** : Configurez UFW
```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

2. **Permissions** : Vérifiez régulièrement les permissions des fichiers
3. **Backups** : Configurez des sauvegardes automatiques de la base de données

---

## 📝 Notes importantes

- Remplacez `votre-domaine.com` par votre domaine réel
- Remplacez les mots de passe par des valeurs sécurisées
- Générez un `APP_SECRET` unique avec : `openssl rand -hex 32`
- Configurez correctement le `MAILER_DSN` pour les emails
- Ajustez `CORS_ALLOW_ORIGIN` selon votre configuration

---

**Bon déploiement ! 🚀**

