# 📁 FICHIERS IMPORTANTS POUR LE DOSSIER PROJET

## 🎯 BACKEND (Symfony)

### 🔐 Authentification & Sécurité
- `backend/src/Controller/SecurityController.php` - Inscription, connexion, profil
- `backend/src/Entity/User.php` - Modèle utilisateur avec rôles
- `backend/config/packages/security.yaml` - Configuration sécurité
- `backend/config/packages/lexik_jwt_authentication.yaml` - JWT

### 🏠 Gestion des Propriétés
- `backend/src/Controller/Admin/AdminPropertyController.php` - CRUD Admin
- `backend/src/Controller/Proprietaire/ProprietairePropertyController.php` - CRUD Propriétaire
- `backend/src/Entity/Property.php` - Modèle propriété
- `backend/src/Entity/Unit.php` - Modèle unité
- `backend/src/Service/GeocodingService.php` - Géocodage automatique

### 📅 Système de Réservation
- `backend/src/Controller/BookingController.php` - Réservations utilisateurs
- `backend/src/Controller/Proprietaire/ProprietaireBookingController.php` - Gestion propriétaire
- `backend/src/Entity/Booking.php` - Modèle réservation
- `backend/src/Service/BookingManager.php` - Logique métier réservations

### 💬 Messagerie
- `backend/src/Controller/MessagingController.php` - Chat entre utilisateurs
- `backend/src/Entity/Conversation.php` - Modèle conversation
- `backend/src/Entity/Message.php` - Modèle message

### ⭐ Système d'Avis
- `backend/src/Controller/ReviewController.php` - Avis et notes
- `backend/src/Entity/Review.php` - Modèle avis

### 📧 Emails
- `backend/src/Service/EmailService.php` - Service d'envoi d'emails
- `backend/templates/emails/welcome.html.twig` - Template email bienvenue
- `backend/templates/emails/booking_confirmation.html.twig` - Template confirmation

### 📤 Upload d'Images
- `backend/src/Controller/FileUploadController.php` - Upload fichiers
- `backend/src/Service/FileUploadService.php` - Service upload

### 📊 Base de Données
- `backend/src/Repository/PropertyRepository.php` - Requêtes propriétés
- `backend/src/DataFixtures/AppFixtures.php` - Données de test

---

## 🎨 FRONTEND (Angular)

### 🏠 Page d'Accueil & Liste
- `frontend/src/app/features/property-list/property-list.component.ts` - Liste propriétés
- `frontend/src/app/features/property-list/property-list.component.html` - Template liste
- `frontend/src/app/features/property-detail/property-detail.component.ts` - Détails propriété

### 🗺️ Carte Interactive
- `frontend/src/app/shared/components/property-map/property-map.component.ts` - Carte Leaflet
- `frontend/src/app/shared/components/property-map/property-map.component.html` - Template carte

### 🔐 Authentification
- `frontend/src/app/features/login/login.component.ts` - Connexion
- `frontend/src/app/features/register/register.component.ts` - Inscription
- `frontend/src/app/core/services/auth.service.ts` - Service authentification
- `frontend/src/app/core/guards/auth.guard.ts` - Guard authentification

### 👤 Profil Utilisateur
- `frontend/src/app/features/profile/profile.component.ts` - Gestion profil

### 🏢 Administration
- `frontend/src/app/features/admin/properties/admin-property-form.component.ts` - Formulaire création admin
- `frontend/src/app/features/admin/properties/admin-property-form.component.html` - Template formulaire

### 👨‍💼 Espace Propriétaire
- `frontend/src/app/features/proprietaire/properties/proprietaire-property-form.component.ts` - Formulaire propriétaire
- `frontend/src/app/features/proprietaire/bookings/proprietaire-bookings.component.ts` - Gestion réservations

### 💬 Messagerie
- `frontend/src/app/features/messaging/messaging.component.ts` - Interface chat
- `frontend/src/app/core/services/messaging.service.ts` - Service messagerie

### ⭐ Avis & Notes
- `frontend/src/app/shared/components/reviews/reviews.component.ts` - Composant avis
- `frontend/src/app/core/services/review.service.ts` - Service avis

### 🎨 Services & Utilitaires
- `frontend/src/app/core/services/coliving-api.service.ts` - API principale
- `frontend/src/app/core/services/admin-api.service.ts` - API admin
- `frontend/src/app/core/services/upload.service.ts` - Upload images
- `frontend/src/app/core/interceptors/jwt.interceptor.ts` - Intercepteur JWT
- `frontend/src/app/core/services/seo.service.ts` - SEO dynamique

### 🎯 Routing
- `frontend/src/app/app.routes.ts` - Configuration routes

### 🎨 Styles Globaux
- `frontend/src/styles.scss` - Styles Tailwind + animations

---

## 📋 CONFIGURATION

### Backend
- `backend/composer.json` - Dépendances PHP
- `backend/.env` - Variables d'environnement
- `backend/config/services.yaml` - Configuration services

### Frontend
- `frontend/package.json` - Dépendances Node.js
- `frontend/angular.json` - Configuration Angular
- `frontend/tailwind.config.js` - Configuration Tailwind

---

## 📝 DOCUMENTATION

- `README.md` - Documentation principale
- `RESUME_PRESENTATION.md` - Résumé présentation
- `AMELIORATIONS_PRIORITAIRES.md` - Améliorations futures

---

## 🎯 SECTIONS DE CODE À SCREENSHOT

### Backend - Points clés à montrer :

1. **SecurityController::register()** - Inscription avec hash password
2. **AdminPropertyController::create()** - Création avec géocodage automatique
3. **BookingManager::createBooking()** - Logique création réservation
4. **MessagingController::sendMessage()** - Envoi message avec notifications
5. **ReviewController::create()** - Création avis avec calcul moyenne
6. **EmailService::sendWelcomeEmail()** - Envoi email automatique
7. **GeocodingService::geocodeAddress()** - Géocodage automatique

### Frontend - Points clés à montrer :

1. **property-list.component.ts** - Chargement propriétés avec filtres
2. **property-map.component.ts** - Carte interactive Leaflet
3. **auth.service.ts** - Gestion authentification JWT
4. **messaging.component.ts** - Interface chat temps réel
5. **admin-property-form.component.ts** - Formulaire création avec upload
6. **jwt.interceptor.ts** - Intercepteur pour tokens
7. **seo.service.ts** - SEO dynamique

---

## 📸 ORDRE RECOMMANDÉ POUR LES SCREENSHOTS

1. Architecture générale (structure dossiers)
2. Backend - Entités principales (User, Property, Booking)
3. Backend - Contrôleurs principaux (Security, Property, Booking)
4. Backend - Services (Geocoding, Email, Upload)
5. Frontend - Composants principaux (PropertyList, PropertyDetail)
6. Frontend - Services (Auth, API, Messaging)
7. Frontend - Carte interactive (PropertyMap)
8. Configuration (routes, guards, interceptors)
9. Styles & Animations (Tailwind, animations CSS)

