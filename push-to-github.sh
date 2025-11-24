#!/bin/bash

# 📤 Script pour pousser le projet sur GitHub
# Usage: ./push-to-github.sh

set -e

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

GIT_REPO="https://github.com/Flixbad/coliv-up.git"

echo -e "${GREEN}📤 Préparation du push vers GitHub${NC}"

# Vérifier si Git est initialisé
if [ ! -d ".git" ]; then
    echo -e "${YELLOW}🔧 Initialisation de Git...${NC}"
    git init
    git branch -M main
fi

# Vérifier si le remote existe
if ! git remote | grep -q "origin"; then
    echo -e "${YELLOW}🔗 Ajout du remote GitHub...${NC}"
    git remote add origin "$GIT_REPO"
else
    echo -e "${YELLOW}🔄 Mise à jour du remote...${NC}"
    git remote set-url origin "$GIT_REPO"
fi

# Vérifier le statut
echo -e "${YELLOW}📊 Statut Git...${NC}"
git status

# Demander confirmation
read -p "Voulez-vous continuer et pousser vers GitHub ? (y/n) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    echo -e "${RED}❌ Annulé${NC}"
    exit 1
fi

# Ajouter tous les fichiers
echo -e "${YELLOW}➕ Ajout des fichiers...${NC}"
git add .

# Commit
echo -e "${YELLOW}💾 Création du commit...${NC}"
read -p "Message de commit (ou appuyez sur Entrée pour utiliser le message par défaut): " commit_message

if [ -z "$commit_message" ]; then
    commit_message="Initial commit - Coliv'up project"
fi

git commit -m "$commit_message"

# Push vers GitHub
echo -e "${YELLOW}🚀 Push vers GitHub...${NC}"
git push -u origin main || git push -u origin master

echo -e "${GREEN}✅ Projet poussé vers GitHub avec succès !${NC}"
echo -e "${GREEN}🔗 Dépôt: $GIT_REPO${NC}"

