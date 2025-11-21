# RÉSUMÉ PRÉSENTATION COLIV'UP - 35 MINUTES

## ⏱️ TIMING RECOMMANDÉ

- **Introduction** : 5 minutes
- **Architecture & Technologies** : 10 minutes
- **Fonctionnalités** : 10 minutes
- **Sécurité & Performance** : 5 minutes
- **Défis & Solutions** : 3 minutes
- **Questions/Réponses** : 2 minutes

---

## 📋 PARTIE 1 : INTRODUCTION (5 min)

### Présentation du projet
- **Nom** : Coliv'up
- **Type** : Plateforme web de gestion et réservation de colocations
- **Public** : Étudiants et jeunes professionnels
- **Objectif** : Faciliter la mise en relation propriétaires/locataires

### Architecture choisie
- **SPA (Single Page Application)** avec API REST
- **Séparation frontend/backend** pour scalabilité et maintenabilité

---

## 🏗️ PARTIE 2 : ARCHITECTURE & TECHNOLOGIES (10 min)

### Frontend
- **Angular 18** : Framework complet avec TypeScript
- **TypeScript 5.8** : Typage statique
- **Tailwind CSS 3.4** : Framework CSS utility-first
- **RxJS 7.8** : Programmation réactive
- **Leaflet 1.9** : Cartes interactives

### Backend
- **Symfony 7.1** : Framework PHP moderne
- **PHP 8.2+** : Version récente
- **Doctrine ORM 3.5** : Gestion base de données
- **Lexik JWT Bundle 3.1** : Authentification par tokens
- **API Platform** : Framework API REST

### Base de données
- **PostgreSQL/MySQL** : Base relationnelle
- **Doctrine Migrations** : Gestion des versions
- **Doctrine Fixtures** : Données de test

### Outils
- **Git** : Gestion de version
- **Composer** : Dépendances PHP
- **npm** : Dépendances JavaScript

---

## ⚙️ PARTIE 3 : FONCTIONNALITÉS (10 min)

### 1. Authentification
- Inscription/Connexion avec JWT
- Hashage bcrypt des mots de passe
- Guards Angular pour protection routes
- Interceptors HTTP pour ajout automatique du token

### 2. Gestion propriétés/unités
- CRUD complet
- Upload photos multiples avec validation
- Recherche et filtrage
- Carte interactive (Leaflet)
- Galerie photo avec lightbox

### 3. Système de réservation
- Processus : PENDING → CONFIRMED/CANCELLED
- Vérification conflits de dates
- Calcul jours ouvrés
- Notifications automatiques

### 4. Avis et notes
- Notation multi-critères (4 critères)
- Modération par admin
- Réponses propriétaires
- Calcul automatique moyenne

### 5. Messagerie interne
- Conversations automatiques
- Messages en temps réel (polling)
- Indicateurs non lus

### 6. Fonctionnalités avancées
- Favoris
- Comparaison (jusqu'à 3 propriétés)
- Historique de recherche
- Notifications
- Mode sombre
- Calendrier disponibilité

---

## 🔒 PARTIE 4 : SÉCURITÉ & PERFORMANCE (5 min)

### Sécurité
- JWT avec expiration
- Hashage bcrypt
- Validation serveur (Symfony Validator)
- Requêtes paramétrées (protection SQL injection)
- CSRF protection
- Validation uploads (type, taille)

### Performance
- Lazy loading images
- Eager loading Doctrine
- Change Detection OnPush
- Signals Angular
- Requêtes optimisées

---

## 🎯 PARTIE 5 : DÉFIS & SOLUTIONS (3 min)

1. **Disponibilités** : Compteurs réel/prévisionnel
2. **Upload fichiers** : Service dédié avec validation
3. **Synchronisation** : RxJS et polling
4. **Responsive** : Tailwind CSS mobile-first

---

## ❓ PARTIE 6 : QUESTIONS/RÉPONSES (2 min)

### Pourquoi Angular ?
Framework complet, TypeScript natif, architecture structurée

### Comment fonctionne JWT ?
Token signé contenant infos utilisateur, vérifié à chaque requête

### Sécurité ?
JWT, bcrypt, validation serveur, requêtes paramétrées, CSRF

### Pourquoi séparer frontend/backend ?
Développement indépendant, scalabilité, réutilisabilité API

### Défis principaux ?
Disponibilités, uploads, synchronisation, responsive

---

## 📊 STRUCTURE POWERPOINT

1. Titre + Nom
2. Présentation projet
3. Architecture (schéma)
4. Stack technique Frontend
5. Stack technique Backend
6. Fonctionnalités (captures)
7. Sécurité
8. Défis/Solutions
9. Démonstration
10. Conclusion

---

## 💡 POINTS FORTS À MENTIONNER

- Architecture moderne
- Sécurité complète
- Design responsive
- Fonctionnalités abouties
- Code organisé
- Technologies récentes

---

## 🚀 COMMANDES IMPORTANTES

**Backend :**
- `composer install`
- `php bin/console doctrine:migrations:migrate`
- `php bin/console doctrine:fixtures:load`
- `symfony server:start`

**Frontend :**
- `npm install`
- `ng serve`
- `ng build`

---

**Bonne chance ! 🎯**

