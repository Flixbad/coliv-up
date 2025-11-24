#!/bin/bash

# 🔧 Script d'installation initiale pour VPS Hostinger
# Usage: ./setup-vps.sh

set -e

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

echo -e "${GREEN}🚀 Installation initiale du VPS pour Coliv'up${NC}"

# 1. Mise à jour du système
echo -e "${YELLOW}📦 Mise à jour du système...${NC}"
sudo apt update && sudo apt upgrade -y

# 2. Installation des dépendances de base
echo -e "${YELLOW}📦 Installation des dépendances de base...${NC}"
sudo apt install -y curl wget git unzip software-properties-common lsb-release ca-certificates apt-transport-https

# 3. Installation de PHP 8.2
echo -e "${YELLOW}🐘 Installation de PHP 8.2...${NC}"
sudo wget -O /etc/apt/trusted.gpg.d/php.gpg https://packages.sury.org/php/apt.gpg
echo "deb https://packages.sury.org/php/ $(lsb_release -sc) main" | sudo tee /etc/apt/sources.list.d/php.list
sudo apt update
sudo apt install -y php8.2 php8.2-cli php8.2-fpm php8.2-common php8.2-mysql php8.2-zip \
    php8.2-gd php8.2-mbstring php8.2-curl php8.2-xml php8.2-bcmath php8.2-intl

# 4. Installation de Composer
echo -e "${YELLOW}📦 Installation de Composer...${NC}"
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer

# 5. Installation de MariaDB
echo -e "${YELLOW}🗄️  Installation de MariaDB...${NC}"
sudo apt install -y mariadb-server mariadb-client
sudo systemctl start mariadb
sudo systemctl enable mariadb

# 6. Installation de Nginx
echo -e "${YELLOW}🌐 Installation de Nginx...${NC}"
sudo apt install -y nginx
sudo systemctl start nginx
sudo systemctl enable nginx

# 7. Installation de Node.js
echo -e "${YELLOW}📦 Installation de Node.js...${NC}"
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# 8. Configuration du firewall
echo -e "${YELLOW}🔥 Configuration du firewall...${NC}"
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw --force enable

# 9. Création du répertoire du projet
echo -e "${YELLOW}📂 Création du répertoire du projet...${NC}"
sudo mkdir -p /var/www/colivup
sudo chown -R $USER:$USER /var/www/colivup

echo -e "${GREEN}✅ Installation terminée !${NC}"
echo -e "${YELLOW}📝 Prochaines étapes :${NC}"
echo -e "1. Configurez MariaDB : sudo mysql_secure_installation"
echo -e "2. Créez la base de données et l'utilisateur"
echo -e "3. Clonez le dépôt Git dans /var/www/colivup"
echo -e "4. Configurez les fichiers .env"
echo -e "5. Exécutez les migrations"
echo -e "6. Configurez Nginx"
echo -e "7. Build le frontend"

