#!/bin/bash

# 🚀 Script de Déploiement Automatique pour VPS Hostinger
# Usage: ./SCRIPTS_DEPLOIEMENT.sh

set -e

echo "🚀 Déploiement de Coliv'up sur VPS Hostinger"
echo "=============================================="

# Variables
PROJECT_DIR="/var/www/colivup"
BACKEND_DIR="$PROJECT_DIR/backend"
FRONTEND_DIR="$PROJECT_DIR/frontend"
DB_NAME="colivup"
DB_USER="colivup_user"

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Fonction pour afficher les messages
print_success() {
    echo -e "${GREEN}✅ $1${NC}"
}

print_error() {
    echo -e "${RED}❌ $1${NC}"
}

print_info() {
    echo -e "${YELLOW}ℹ️  $1${NC}"
}

# Vérification des prérequis
print_info "Vérification des prérequis..."

if ! command -v php &> /dev/null; then
    print_error "PHP n'est pas installé"
    exit 1
fi

if ! command -v composer &> /dev/null; then
    print_error "Composer n'est pas installé"
    exit 1
fi

if ! command -v node &> /dev/null; then
    print_error "Node.js n'est pas installé"
    exit 1
fi

if ! command -v nginx &> /dev/null; then
    print_error "Nginx n'est pas installé"
    exit 1
fi

print_success "Tous les prérequis sont installés"

# Création des répertoires
print_info "Création des répertoires..."
sudo mkdir -p $PROJECT_DIR
sudo mkdir -p $BACKEND_DIR
sudo mkdir -p $FRONTEND_DIR
sudo chown -R $USER:$USER $PROJECT_DIR
print_success "Répertoires créés"

# Configuration du backend
if [ -d "$BACKEND_DIR" ]; then
    print_info "Configuration du backend..."
    cd $BACKEND_DIR
    
    # Installation des dépendances
    print_info "Installation des dépendances Composer..."
    composer install --no-dev --optimize-autoloader
    
    # Configuration des permissions
    print_info "Configuration des permissions..."
    sudo chown -R www-data:www-data var/
    sudo chmod -R 755 var/
    
    # Migrations
    print_info "Exécution des migrations..."
    php bin/console doctrine:migrations:migrate --no-interaction || print_error "Erreur lors des migrations"
    
    # Cache
    print_info "Warmup du cache..."
    php bin/console cache:clear --env=prod
    php bin/console cache:warmup --env=prod
    
    print_success "Backend configuré"
else
    print_error "Le répertoire backend n'existe pas"
fi

# Configuration du frontend
if [ -d "$FRONTEND_DIR" ]; then
    print_info "Configuration du frontend..."
    cd $FRONTEND_DIR
    
    # Installation des dépendances
    print_info "Installation des dépendances npm..."
    npm install
    
    # Build
    print_info "Build de l'application Angular..."
    npm run build -- --configuration production
    
    print_success "Frontend configuré"
else
    print_error "Le répertoire frontend n'existe pas"
fi

# Redémarrage des services
print_info "Redémarrage des services..."
sudo systemctl restart nginx
sudo systemctl restart php8.2-fpm
print_success "Services redémarrés"

echo ""
print_success "Déploiement terminé !"
echo ""
print_info "Vérifiez votre application sur :"
echo "  - Frontend: http://votre-domaine.com"
echo "  - API: http://api.votre-domaine.com/api"

