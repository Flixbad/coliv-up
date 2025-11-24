#!/bin/bash

# 🚀 Script de déploiement automatique pour Coliv'up
# Usage: ./deploy.sh

set -e  # Arrêter en cas d'erreur

# Couleurs pour les messages
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration
PROJECT_DIR="/var/www/colivup"
BACKEND_DIR="$PROJECT_DIR/backend"
FRONTEND_DIR="$PROJECT_DIR/frontend"

echo -e "${GREEN}🚀 Début du déploiement Coliv'up${NC}"

# Vérifier que nous sommes dans le bon répertoire
if [ ! -d "$PROJECT_DIR" ]; then
    echo -e "${RED}❌ Erreur: Le répertoire $PROJECT_DIR n'existe pas${NC}"
    exit 1
fi

cd "$PROJECT_DIR"

# 1. Mise à jour depuis Git
echo -e "${YELLOW}📥 Mise à jour depuis Git...${NC}"
git fetch origin
git pull origin main || git pull origin master

# 2. Backend Symfony
echo -e "${YELLOW}🔧 Mise à jour du backend Symfony...${NC}"
cd "$BACKEND_DIR"

# Installation des dépendances
echo -e "${YELLOW}📦 Installation des dépendances Composer...${NC}"
composer install --no-dev --optimize-autoloader --no-interaction

# Exécution des migrations
echo -e "${YELLOW}🗄️  Exécution des migrations...${NC}"
php bin/console doctrine:migrations:migrate --no-interaction

# Nettoyage et optimisation du cache
echo -e "${YELLOW}🧹 Nettoyage du cache...${NC}"
php bin/console cache:clear --env=prod --no-interaction
php bin/console cache:warmup --env=prod --no-interaction

# Vérification des permissions
echo -e "${YELLOW}🔐 Vérification des permissions...${NC}"
sudo chown -R www-data:www-data var/
sudo chmod -R 755 var/
sudo chown -R www-data:www-data public/uploads/
sudo chmod -R 755 public/uploads/

# 3. Frontend Angular
echo -e "${YELLOW}🎨 Mise à jour du frontend Angular...${NC}"
cd "$FRONTEND_DIR"

# Installation des dépendances
echo -e "${YELLOW}📦 Installation des dépendances npm...${NC}"
npm install --production

# Build de production
echo -e "${YELLOW}🏗️  Build de production...${NC}"
npm run build

# 4. Redémarrage des services
echo -e "${YELLOW}🔄 Redémarrage des services...${NC}"
sudo systemctl reload nginx
sudo systemctl restart php8.2-fpm

# 5. Vérification
echo -e "${YELLOW}✅ Vérification...${NC}"
if [ -d "$FRONTEND_DIR/dist/frontend/browser" ]; then
    echo -e "${GREEN}✅ Build frontend réussi${NC}"
else
    echo -e "${RED}❌ Erreur: Build frontend échoué${NC}"
    exit 1
fi

if [ -d "$BACKEND_DIR/var/cache/prod" ]; then
    echo -e "${GREEN}✅ Cache backend généré${NC}"
else
    echo -e "${RED}❌ Erreur: Cache backend non généré${NC}"
    exit 1
fi

echo -e "${GREEN}🎉 Déploiement terminé avec succès !${NC}"
echo -e "${GREEN}🌐 Vérifiez votre application sur https://votre-domaine.com${NC}"

