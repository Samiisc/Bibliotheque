# 📖 BiblioTech — Guide d'installation

## Prérequis
- XAMPP / WAMP / LAMP (PHP 7.4+ et MySQL 5.7+)
- phpMyAdmin (inclus dans XAMPP/WAMP)
- Navigateur web moderne

---

## 🗂️ Structure du projet

```
bibliotheque/
├── index.php                  ← Tableau de bord
├── config/
│   └── database.php           ← Connexion BDD
├── includes/
│   ├── header.php             ← En-tête partagé
│   └── footer.php             ← Pied de page partagé
├── pages/
│   ├── auteurs/index.php      ← CRUD auteurs
│   ├── livres/index.php       ← CRUD livres + dispo
│   ├── abonnes/index.php      ← CRUD abonnés
│   └── emprunts/index.php     ← Emprunts & retours
├── assets/
│   ├── css/style.css          ← Feuille de style
│   └── js/app.js              ← Scripts JavaScript
└── sql/
    └── bibliotheque.sql       ← Script SQL complet
```

---

## ⚙️ Installation étape par étape

### 1. Copier le projet
Copiez le dossier `bibliotheque/` dans :
- **XAMPP** : `C:/xampp/htdocs/bibliotheque/`
- **WAMP**  : `C:/wamp64/www/bibliotheque/`
- **Linux** : `/var/www/html/bibliotheque/`

### 2. Créer la base de données (phpMyAdmin)
1. Ouvrez **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Cliquez sur **"Importer"** (onglet en haut)
3. Sélectionnez le fichier `sql/bibliotheque.sql`
4. Cliquez sur **"Exécuter"**

### 3. Configurer la connexion
Ouvrez `config/database.php` et ajustez si nécessaire :
```php
define('DB_USER', 'root');   // votre utilisateur MySQL
define('DB_PASS', '');       // votre mot de passe MySQL
```

### 4. Lancer l'application
Ouvrez votre navigateur :
```
http://localhost/bibliotheque/
```

---

## 📊 Ce que contient le script SQL

| Élément        | Contenu                                         |
|----------------|-------------------------------------------------|
| Tables         | AUTEUR, LIVRE, ABONNE, EMPRUNT                 |
| Contraintes    | PK, FK, UNIQUE (email)                          |
| Index          | Sur toutes les clés étrangères et date_retour   |
| Vues           | VUE_LIVRES_DISPONIBILITE, VUE_EMPRUNTS_ACTIFS, VUE_HISTORIQUE_EMPRUNTS |
| Fonctions      | fn_livre_disponible(), fn_emprunts_actifs_abonne() |
| Triggers       | Empêche l'emprunt d'un livre non disponible     |
| Données test   | 6 auteurs, 10 livres, 5 abonnés, 5 emprunts     |

---

## 🚀 Fonctionnalités

- ✅ Tableau de bord avec statistiques
- ✅ CRUD complet : auteurs, livres, abonnés
- ✅ Statut de disponibilité en temps réel
- ✅ Enregistrement d'emprunts (avec protection doublon)
- ✅ Enregistrement des retours (1 clic)
- ✅ Historique des emprunts
- ✅ Recherche en direct dans les tableaux
- ✅ Règles métier enforced via triggers SQL
