# ⚡ Démarrage Rapide

## 🚀 Push vers GitHub

1. **Rendre le script exécutable** (déjà fait) :
```bash
chmod +x push-to-github.sh
```

2. **Exécuter le script** :
```bash
./push-to-github.sh
```

Le script va :
- Initialiser Git si nécessaire
- Ajouter le remote GitHub
- Ajouter tous les fichiers
- Créer un commit
- Pousser vers GitHub

## 🖥️ Déploiement sur VPS Hostinger

### Option 1 : Installation automatique (recommandé)

1. **Sur votre VPS**, exécutez le script d'installation :
```bash
wget https://raw.githubusercontent.com/Flixbad/coliv-up/main/setup-vps.sh
chmod +x setup-vps.sh
./setup-vps.sh
```

2. **Configurez MariaDB** :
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

3. **Clonez le dépôt** :
```bash
cd /var/www
sudo git clone https://github.com/Flixbad/coliv-up.git colivup
sudo chown -R $USER:$USER colivup
cd colivup
```

4. **Configurez le backend** :
```bash
cd backend
composer install --no-dev --optimize-autoloader
cp .env.example .env.production
nano .env.production  # Configurez DATABASE_URL, JWT, etc.
```

5. **Générez les clés JWT** :
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

6. **Exécutez les migrations** :
```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

7. **Configurez le frontend** :
```bash
cd ../frontend
npm install
nano src/environments/environment.prod.ts  # Configurez apiUrl
npm run build
```

8. **Configurez Nginx** :
```bash
sudo cp nginx/colivup-api.conf /etc/nginx/sites-available/
sudo cp nginx/colivup-frontend.conf /etc/nginx/sites-available/
sudo nano /etc/nginx/sites-available/colivup-api.conf  # Modifiez server_name
sudo nano /etc/nginx/sites-available/colivup-frontend.conf  # Modifiez server_name
sudo ln -s /etc/nginx/sites-available/colivup-api /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/colivup-frontend /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

9. **Configurez les permissions** :
```bash
cd /var/www/colivup
sudo chown -R www-data:www-data backend/var/
sudo chown -R www-data:www-data backend/public/uploads/
sudo chmod -R 755 backend/var/
sudo chmod -R 755 backend/public/uploads/
```

### Option 2 : Déploiement manuel

Suivez le guide complet : [GUIDE_DEPLOIEMENT_VPS.md](GUIDE_DEPLOIEMENT_VPS.md)

## 🔄 Mises à jour futures

Pour mettre à jour l'application après le déploiement initial :

```bash
cd /var/www/colivup
./deploy.sh
```

Le script `deploy.sh` va automatiquement :
- Récupérer les dernières modifications depuis GitHub
- Mettre à jour les dépendances
- Exécuter les migrations
- Rebuild le frontend
- Redémarrer les services

## ✅ Vérification

- **Backend API** : `http://VOTRE_IP/api` ou `https://api.votre-domaine.com/api`
- **Frontend** : `http://VOTRE_IP` ou `https://votre-domaine.com`

## 🔒 SSL (Optionnel mais recommandé)

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d votre-domaine.com -d www.votre-domaine.com
sudo certbot --nginx -d api.votre-domaine.com
```

---

**Besoin d'aide ?** Consultez [GUIDE_DEPLOIEMENT_VPS.md](GUIDE_DEPLOIEMENT_VPS.md) pour plus de détails.

