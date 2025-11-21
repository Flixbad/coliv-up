# 🔐 Reconnexion à MariaDB

## ✅ Solution 1 : Connexion avec le mot de passe défini

Vous avez défini le mot de passe `Fluxbad-69009695869` pour root. Essayez de vous connecter :

```bash
# Connexion avec mot de passe
sudo mysql -u root -p
# Quand il demande le mot de passe, entrez : Fluxbad-69009695869
```

**⚠️ Note :** Le mot de passe est sensible à la casse. Assurez-vous d'utiliser exactement : `Fluxbad-69009695869`

---

## 🔧 Solution 2 : Si le mot de passe ne fonctionne pas

Si vous ne vous souvenez plus du mot de passe ou s'il ne fonctionne pas, voici comment réinitialiser :

### Étape 1 : Arrêter MariaDB

```bash
sudo systemctl stop mariadb
```

### Étape 2 : Démarrer MariaDB en mode safe (sans authentification)

```bash
sudo mysqld_safe --skip-grant-tables --skip-networking &
```

### Étape 3 : Se connecter sans mot de passe

```bash
mysql -u root
```

### Étape 4 : Réinitialiser le mot de passe

```sql
-- Dans MySQL, exécutez :
FLUSH PRIVILEGES;
ALTER USER 'root'@'localhost' IDENTIFIED BY 'Fluxbad-69009695869';
FLUSH PRIVILEGES;
EXIT;
```

### Étape 5 : Arrêter le mode safe et redémarrer MariaDB normalement

```bash
# Tuer le processus mysqld_safe
sudo pkill mysqld_safe

# Redémarrer MariaDB normalement
sudo systemctl start mariadb
```

### Étape 6 : Tester la connexion

```bash
sudo mysql -u root -p
# Entrez le mot de passe : Fluxbad-69009695869
```

---

## 🚀 Solution 3 : Utiliser sudo mysql (sans mot de passe)

Sur Debian, vous pouvez vous connecter en tant que root système sans mot de passe MySQL :

```bash
sudo mysql -u root
```

Cette méthode fonctionne car vous êtes authentifié en tant que root système, pas en tant qu'utilisateur MySQL.

---

## 💡 Solution 4 : Créer un nouveau mot de passe simple

Si vous voulez réinitialiser complètement :

```bash
# Connexion en root système
sudo mysql -u root

# Dans MySQL :
ALTER USER 'root'@'localhost' IDENTIFIED BY 'nouveau_mot_de_passe';
FLUSH PRIVILEGES;
EXIT;
```

---

## ✅ Vérification

Une fois reconnecté, vérifiez que tout fonctionne :

```sql
SHOW DATABASES;
SELECT User, Host FROM mysql.user;
```

---

## 📋 Commandes utiles

```bash
# Vérifier le statut de MariaDB
sudo systemctl status mariadb

# Redémarrer MariaDB
sudo systemctl restart mariadb

# Voir les logs
sudo tail -f /var/log/mysql/error.log
```

