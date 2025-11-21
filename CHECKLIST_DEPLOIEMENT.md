# ✅ Checklist de Déploiement VPS

## 📋 AVANT LE DÉPLOIEMENT

### Préparation locale
- [ ] Code backend testé et fonctionnel
- [ ] Code frontend testé et fonctionnel
- [ ] Base de données locale fonctionnelle
- [ ] Variables d'environnement documentées
- [ ] Fichiers sensibles dans .gitignore

### Informations nécessaires
- [ ] IP du VPS
- [ ] Identifiants SSH
- [ ] Domaine configuré (optionnel)
- [ ] Mot de passe base de données choisi
- [ ] Secret APP_SECRET généré
- [ ] Passphrase JWT choisie

---

## 🔧 INSTALLATION SERVEUR

### Système
- [ ] Connexion SSH réussie
- [ ] Système mis à jour (`apt update && apt upgrade`)
- [ ] Utilisateur non-root créé (recommandé)

### Logiciels
- [ ] PHP 8.2+ installé
- [ ] Composer installé
- [ ] Node.js 20+ installé
- [ ] Nginx installé
- [ ] MySQL installé
- [ ] Certbot installé (pour SSL)

### Base de données
- [ ] Base de données créée
- [ ] Utilisateur DB créé
- [ ] Permissions DB configurées
- [ ] Connexion testée

---

## 📦 DÉPLOIEMENT CODE

### Backend
- [ ] Code uploadé sur le serveur
- [ ] Fichier `.env.prod` créé et configuré
- [ ] Dépendances Composer installées
- [ ] Clés JWT générées
- [ ] Migrations exécutées
- [ ] Permissions var/ configurées
- [ ] Cache Symfony généré

### Frontend
- [ ] Build Angular créé (production)
- [ ] Fichier `environment.prod.ts` configuré
- [ ] Build uploadé sur le serveur
- [ ] Permissions configurées

---

## 🌐 CONFIGURATION NGINX

### Configuration
- [ ] Fichier de config API créé
- [ ] Fichier de config Frontend créé
- [ ] Sites activés (symlinks)
- [ ] Configuration testée (`nginx -t`)
- [ ] Nginx redémarré

### SSL/HTTPS
- [ ] Certificats SSL générés (Certbot)
- [ ] Redirections HTTP -> HTTPS configurées
- [ ] Renouvellement automatique configuré

---

## 🔒 SÉCURITÉ

### Firewall
- [ ] UFW installé et configuré
- [ ] Ports 22, 80, 443 ouverts
- [ ] Autres ports fermés

### Permissions
- [ ] Permissions fichiers correctes
- [ ] Utilisateur www-data configuré
- [ ] Fichiers sensibles protégés

### Variables d'environnement
- [ ] APP_SECRET unique et sécurisé
- [ ] Mot de passe DB fort
- [ ] Passphrase JWT sécurisée
- [ ] Pas de secrets dans le code

---

## ✅ TESTS

### Backend
- [ ] API accessible : `curl https://api.votre-domaine.com/api/properties`
- [ ] Authentification fonctionne
- [ ] Upload d'images fonctionne
- [ ] Base de données accessible

### Frontend
- [ ] Site accessible : `https://votre-domaine.com`
- [ ] Routing Angular fonctionne
- [ ] Appels API fonctionnent
- [ ] Images chargées correctement

### Fonctionnalités
- [ ] Inscription/Connexion
- [ ] Liste des propriétés
- [ ] Carte interactive
- [ ] Réservations
- [ ] Messagerie
- [ ] Notifications

---

## 📊 MONITORING

### Logs
- [ ] Logs Nginx configurés
- [ ] Logs Symfony configurés
- [ ] Logs PHP-FPM accessibles

### Services
- [ ] Nginx actif et démarré au boot
- [ ] PHP-FPM actif et démarré au boot
- [ ] MySQL actif et démarré au boot

### Sauvegardes
- [ ] Script de sauvegarde DB créé
- [ ] Crontab configuré pour sauvegardes
- [ ] Test de restauration effectué

---

## 🚀 POST-DÉPLOIEMENT

### Optimisations
- [ ] Cache Nginx configuré
- [ ] Compression Gzip activée
- [ ] PHP-FPM optimisé
- [ ] Opcache activé

### Documentation
- [ ] Accès SSH documenté
- [ ] Identifiants DB sauvegardés (sécurisé)
- [ ] Procédure de mise à jour documentée
- [ ] Contacts support notés

---

## 🆘 EN CAS DE PROBLÈME

### Commandes utiles
```bash
# Vérifier les services
sudo systemctl status nginx
sudo systemctl status php8.2-fpm
sudo systemctl status mysql

# Vérifier les logs
sudo tail -f /var/log/nginx/error.log
sudo tail -f /var/www/colivup/backend/var/log/prod.log

# Tester la configuration
sudo nginx -t
php bin/console debug:router

# Vérifier les permissions
ls -la /var/www/colivup/
```

### Contacts
- Support Hostinger : [support.hostinger.com](https://support.hostinger.com)
- Documentation Symfony : [symfony.com/doc](https://symfony.com/doc)
- Documentation Angular : [angular.io/docs](https://angular.io/docs)

