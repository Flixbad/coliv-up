#!/bin/bash

# 🔒 Script de sécurisation MariaDB pour Debian 13
# Alternative à mysql_secure_installation

set -e

echo "🔒 Sécurisation de MariaDB"
echo "=========================="

# Vérification des privilèges root
if [ "$EUID" -ne 0 ]; then 
    echo "❌ Veuillez exécuter ce script en tant que root (sudo)"
    exit 1
fi

# Vérifier que MariaDB est installé
if ! command -v mysql &> /dev/null; then
    echo "❌ MariaDB n'est pas installé"
    echo "Installez-le avec: sudo apt install -y mariadb-server mariadb-client"
    exit 1
fi

# Vérifier que le service est actif
if ! systemctl is-active --quiet mariadb; then
    echo "🔄 Démarrage de MariaDB..."
    systemctl start mariadb
    systemctl enable mariadb
fi

echo ""
echo "📋 Configuration de MariaDB"
echo ""

# Demander le mot de passe root
read -sp "Entrez un mot de passe pour l'utilisateur root MySQL (laissez vide si pas encore défini): " ROOT_PASSWORD
echo ""

# Demander le nom de la base de données
read -p "Nom de la base de données (défaut: colivup): " DB_NAME
DB_NAME=${DB_NAME:-colivup}

# Demander le nom d'utilisateur
read -p "Nom d'utilisateur DB (défaut: flixbad): " DB_USER
DB_USER=${DB_USER:-flixbad}

# Demander le mot de passe utilisateur
read -sp "Mot de passe pour l'utilisateur $DB_USER: " DB_PASSWORD
echo ""

# Créer le script SQL temporaire
SQL_FILE=$(mktemp)
cat > "$SQL_FILE" << EOF
-- Définir le mot de passe root si fourni
$(if [ -n "$ROOT_PASSWORD" ]; then echo "ALTER USER 'root'@'localhost' IDENTIFIED BY '$ROOT_PASSWORD';"; fi)

-- Supprimer les utilisateurs anonymes
DELETE FROM mysql.user WHERE User='';

-- Désactiver la connexion root à distance
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');

-- Supprimer la base de données test
DROP DATABASE IF EXISTS test;
DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';

-- Recharger les privilèges
FLUSH PRIVILEGES;

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Créer l'utilisateur
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASSWORD';

-- Accorder les privilèges
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'localhost';

-- Recharger les privilèges
FLUSH PRIVILEGES;

-- Afficher les bases de données
SHOW DATABASES;

-- Afficher les utilisateurs
SELECT User, Host FROM mysql.user;
EOF

echo "🔄 Exécution des commandes de sécurisation..."
mysql -u root < "$SQL_FILE"

# Nettoyer
rm "$SQL_FILE"

echo ""
echo "✅ MariaDB sécurisé avec succès !"
echo ""
echo "📋 Informations de connexion :"
echo "   Base de données: $DB_NAME"
echo "   Utilisateur: $DB_USER"
echo "   Mot de passe: (celui que vous avez entré)"
echo ""
echo "💡 Pour vous connecter :"
echo "   mysql -u $DB_USER -p $DB_NAME"

