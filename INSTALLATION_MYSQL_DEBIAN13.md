# 🔧 Installation MySQL/MariaDB sur Debian 13

## ⚠️ Problème

Sur Debian 13, les paquets `mysql-server` et `mysql-client` ne sont **pas disponibles** dans les dépôts par défaut.

## ✅ Solution Recommandée : MariaDB

**MariaDB est 100% compatible avec MySQL** et fonctionne parfaitement avec Symfony.

### Installation MariaDB

```bash
sudo apt update
sudo apt install -y mariadb-server mariadb-client
```

### Vérification

```bash
# Vérifier que le service est actif
sudo systemctl status mariadb

# Connexion (identique à MySQL)
sudo mysql -u root -p
```

### Configuration DATABASE_URL

Dans votre fichier `.env.prod`, utilisez :

```env
DATABASE_URL="mysql://flixbad:fluxbad-69009695869@127.0.0.1:3306/colivup?serverVersion=mariadb-10.11&charset=utf8mb4"
```

**💡 Avantages de MariaDB :**
- ✅ 100% compatible avec MySQL
- ✅ Même syntaxe SQL
- ✅ Disponible dans les dépôts Debian
- ✅ Fonctionne parfaitement avec Symfony
- ✅ Même interface de ligne de commande (`mysql`)

---

## 🔧 Solution Alternative : MySQL Oracle

Si vous préférez vraiment MySQL Oracle, voici comment l'installer :

### Étape 1 : Télécharger le package de configuration MySQL

```bash
cd /tmp
wget https://dev.mysql.com/get/mysql-apt-config_0.8.29-1_all.deb
```

### Étape 2 : Installer le package de configuration

```bash
sudo dpkg -i mysql-apt-config_0.8.29-1_all.deb
```

**⚠️ Lors de l'installation, sélectionnez :**
- MySQL Server & Cluster (actuellement sélectionné: mysql-8.0)
- OK

### Étape 3 : Mettre à jour les dépôts

```bash
sudo apt update
```

### Étape 4 : Installer MySQL

```bash
sudo apt install -y mysql-server mysql-client
```

### Étape 5 : Configuration

```bash
# Sécurisation
sudo mysql_secure_installation

# Connexion
sudo mysql -u root -p
```

### Configuration DATABASE_URL

```env
DATABASE_URL="mysql://flixbad:fluxbad-69009695869@127.0.0.1:3306/colivup?serverVersion=8.0&charset=utf8mb4"
```

---

## 📊 Comparaison

| Caractéristique | MariaDB | MySQL Oracle |
|----------------|---------|--------------|
| Compatibilité MySQL | ✅ 100% | ✅ 100% |
| Disponible dans Debian | ✅ Oui | ❌ Non (nécessite dépôt) |
| Facile à installer | ✅ Très simple | ⚠️ Plus complexe |
| Performance | ✅ Excellente | ✅ Excellente |
| Support Symfony | ✅ Parfait | ✅ Parfait |
| Recommandation | ✅ **Recommandé** | ⚠️ Si besoin spécifique |

---

## 💡 Recommandation

**Utilisez MariaDB** - C'est la solution la plus simple et la plus compatible. Symfony et votre application fonctionneront exactement de la même manière.

Les commandes SQL, la syntaxe, et l'interface sont identiques à MySQL.

