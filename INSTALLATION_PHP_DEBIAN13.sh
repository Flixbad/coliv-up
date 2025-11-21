#!/bin/bash

# 🔧 Script d'installation PHP 8.2 pour Debian 13
# Ce script résout le problème "Unable to locate package php8.2"

set -e

echo "🔧 Installation de PHP 8.2 sur Debian 13"
echo "========================================"

# Vérification des privilèges root
if [ "$EUID" -ne 0 ]; then 
    echo "❌ Veuillez exécuter ce script en tant que root (sudo)"
    exit 1
fi

# Étape 1 : Installation des outils de base
echo "📦 Installation des outils de base..."
apt update
apt install -y curl wget git unzip apt-transport-https ca-certificates gnupg lsb-release

# Étape 2 : Ajout du dépôt Sury pour PHP
echo "📦 Ajout du dépôt Sury pour PHP 8.2..."

# Téléchargement et ajout de la clé GPG
curl -fsSL https://packages.sury.org/php/apt.gpg | gpg --dearmor -o /usr/share/keyrings/deb.sury.org-php.gpg

# Ajout du dépôt
echo "deb [signed-by=/usr/share/keyrings/deb.sury.org-php.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" | tee /etc/apt/sources.list.d/sury-php.list

# Mise à jour des dépôts
echo "🔄 Mise à jour des dépôts..."
apt update

# Étape 3 : Installation de PHP 8.2 et extensions
echo "📦 Installation de PHP 8.2 et extensions..."
apt install -y \
    php8.2 \
    php8.2-cli \
    php8.2-fpm \
    php8.2-mysql \
    php8.2-xml \
    php8.2-mbstring \
    php8.2-curl \
    php8.2-zip \
    php8.2-gd \
    php8.2-intl \
    php8.2-bcmath \
    php8.2-opcache

# Vérification de l'installation
echo "✅ Vérification de l'installation..."
php -v

echo ""
echo "✅ PHP 8.2 installé avec succès !"
echo ""
echo "📋 Extensions installées :"
php -m | grep -E "mysql|xml|mbstring|curl|zip|gd|intl|bcmath|opcache"

echo ""
echo "🚀 Vous pouvez maintenant continuer avec l'installation de Composer"

