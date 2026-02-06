# 💧 Système de Gestion d'Eau Potable - Association Imi Agougue

![Statut](https://img.shields.io/badge/Statut-Production-success?style=for-the-badge)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-00000F?style=for-the-badge&logo=mysql&logoColor=white)
![Responsiveness](https://img.shields.io/badge/Design-Responsive-orange?style=for-the-badge)

Une solution web complète et professionnelle développée pour l'**Association Imi Agougue** afin de digitaliser et simplifier la gestion de la distribution d'eau potable dans la région d'Imoughguen (Commune Imi Mqourn).

Ce projet permet une gestion transparente des abonnés, des relevés de compteurs, de la facturation et des rapports financiers.

---

## ✨ Fonctionnalités Clés

### 📊 Tableau de Bord (Dashboard)
- Vue d'ensemble avec statistiques en temps réel.
- Graphiques interactifs (Chart.js) pour le suivi des revenus, dépenses et consommation d'eau.
- Indicateurs clés (KPI) : Nombre d'abonnés, douars, impayés, solde annuel.

### 👥 Gestion des Abonnés
- Base de données centralisée des abonnés par Douar.
- Recherche rapide et filtrage avancé.
- Gestion des frais d'installation et paiements partiels.
- Interface adaptée aux tablettes pour le travail de terrain.

### 📝 Gestion des Consommations (Relevés)
- Saisie rapide des index de compteurs.
- Calcul automatique de la consommation mensuelle.
- Détection des anomalies de consommation.

### 💰 Facturation & Paiements
- Génération automatique des factures basée sur la consommation.
- Impression de factures professionnelles au format PDF.
- Suivi précis des statuts de paiement (Payé/Impayé).
- Historique complet des transactions.

### 📉 Gestion des Dépenses & Financier
- Suivi détaillé des dépenses (Électricité, Main d'œuvre, Matériaux, Divers).
- **Rapports Financiers Automatisés** : Bilan mensuel et annuel (Recettes vs Dépenses).
- Génération de bons de commande et reçus de dépenses.

---

## 🛠️ Stack Technique

*   **Backend** : PHP 8.x (Native, procédural & PDO)
*   **Base de Données** : MySQL
*   **Frontend** : HTML5, CSS3 (Custom + Variables), JavaScript (Vanilla)
*   **Graphiques** : Chart.js
*   **Icônes** : FontAwesome 6
*   **Serveur** : Apache (via XAMPP/cPanel)

---

## 🚀 Installation & Déploiement

### Prérequis
*   Serveur Web (Apache/Nginx)
*   PHP 7.4 ou supérieur
*   MySQL / MariaDB

### Installation Locale (XAMPP/WAMP)
1.  **Cloner le dépôt** :
    ```bash
    git clone https://github.com/BadrECT/APPLICATION_DE_GESTION_D-EAU_POTABLE.git
    ```
2.  Copier les fichiers dans votre dossier `htdocs` ou `www`.
3.  **Base de Données** :
    *   Créer une base de données nommée `water_management_db`.
    *   Importer le fichier `database/schema.sql` via phpMyAdmin.
4.  **Configuration** :
    *   Vérifier les paramètres dans `config/db.php`.
5.  Accéder via `http://localhost/APPLICATION_DE_GESTION_D-EAU_POTABLE`.

### Déploiement (Hébergement Mutualisé - o2switch)
1.  Uploader les fichiers via cPanel (File Manager) ou FTP.
2.  Créer une base de données MySQL via cPanel.
3.  Importer `database/schema.sql`.
4.  Mettre à jour `config/db.php` avec les identifiants de production.

---

## 📱 Aperçu Mobile & Tablette

L'application est entièrement **Responsive**. Elle est optimisée pour une utilisation sur le terrain avec des tablettes (ex: Accent Fast10) pour faciliter la relevée des compteurs par les agents.

---

## 📂 Structure du Projet

```
├── assets/             # CSS, JS, Images
├── config/             # Configuration DB
├── database/           # Schéma SQL
├── includes/           # Header, Sidebar, Composants
├── maintenance/        # Scripts de maintenance
├── utils/              # Outils d'installation et scripts
├── dashboard.php       # Tableau de bord principal
├── index.php           # Page d'accueil publique
├── invoices.php        # Gestion des factures
├── readings.php        # Saisie des relevés
└── tools.php           # Rapports & Outils avancés
```

---

## 👤 Auteur

**Badr Kaanoune**  
*Développeur Full Stack & Créateur de la Solution*

---

© 2026 Association Imi Agougue. Tous droits réservés.
