# 🎯 TOP 10 FICHIERS À SCREENSHOT POUR LE DOSSIER PROJET

## 📸 LISTE PRIORITAIRE (10 fichiers essentiels)

### 🔧 BACKEND (5 fichiers)

1. **`backend/src/Controller/SecurityController.php`**
   - Méthodes : `register()`, `login()`, `updateProfile()`
   - Montre : Authentification JWT, hash password, gestion rôles

2. **`backend/src/Controller/Admin/AdminPropertyController.php`**
   - Méthode : `create()` (lignes 50-115)
   - Montre : CRUD propriétés, géocodage automatique, création unités

3. **`backend/src/Service/GeocodingService.php`**
   - Méthode : `geocodeAddress()`
   - Montre : Intégration API externe, géocodage automatique

4. **`backend/src/Controller/MessagingController.php`**
   - Méthode : `sendMessage()`
   - Montre : Chat temps réel, notifications, gestion conversations

5. **`backend/src/Entity/Property.php`**
   - Montre : Modèle de données, relations Doctrine, annotations

---

### 🎨 FRONTEND (5 fichiers)

6. **`frontend/src/app/features/property-list/property-list.component.ts`**
   - Méthode : `ngOnInit()` (lignes 165-210)
   - Montre : Chargement données, filtres, observables RxJS

7. **`frontend/src/app/shared/components/property-map/property-map.component.ts`**
   - Méthodes : `initMap()`, `addMarkers()`
   - Montre : Intégration Leaflet, carte interactive, marqueurs personnalisés

8. **`frontend/src/app/core/services/auth.service.ts`**
   - Méthodes : `login()`, `register()`, `getToken()`
   - Montre : Gestion JWT, localStorage, signals Angular

9. **`frontend/src/app/features/admin/properties/admin-property-form.component.ts`**
   - Méthode : `submit()` (lignes 152-205)
   - Montre : Formulaire réactif, upload images, gestion erreurs

10. **`frontend/src/app/core/interceptors/jwt.interceptor.ts`**
    - Montre : Intercepteur HTTP, injection token JWT, gestion FormData

---

## 📋 FICHIERS COMPLÉMENTAIRES (si vous avez de la place)

### Backend
- `backend/src/Controller/BookingController.php` - Réservations
- `backend/src/Service/EmailService.php` - Emails automatiques
- `backend/src/Entity/Booking.php` - Modèle réservation

### Frontend
- `frontend/src/app/features/messaging/messaging.component.ts` - Interface chat
- `frontend/src/app/core/services/seo.service.ts` - SEO dynamique
- `frontend/src/app/app.routes.ts` - Configuration routes

---

## 💡 CONSEILS POUR LES SCREENSHOTS

1. **Montrez le code complet** des méthodes importantes (pas juste la signature)
2. **Surlignez** les lignes clés avec des commentaires
3. **Incluez** les imports en haut du fichier
4. **Montrez** les annotations/ décorateurs (PHP attributes, Angular decorators)
5. **Capturez** les parties qui montrent la logique métier complexe

---

## 📐 ORDRE DE PRÉSENTATION RECOMMANDÉ

1. Architecture (structure dossiers)
2. Backend - Entités (Property.php)
3. Backend - Contrôleurs (SecurityController, AdminPropertyController)
4. Backend - Services (GeocodingService)
5. Frontend - Composants (PropertyList, PropertyMap)
6. Frontend - Services (AuthService)
7. Frontend - Configuration (Routes, Interceptors)
8. Fonctionnalités avancées (Messaging, Upload)

