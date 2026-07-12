# FloraConnect — Plateforme web (Symfony + HTML/CSS/JS)

Application web construite avec **Symfony 6.4**, **Twig**, **CSS natif** et **JavaScript vanilla**, sur la base du cahier des charges FloraConnect (connexion fleuristes / cultivateurs / décorateurs / clients).

> Note : le cahier des charges d'origine mentionnait Laravel + Vue.js. Ce livrable a été développé en **Symfony + HTML/CSS/JS** comme demandé, ce qui couvre les mêmes fonctionnalités.

## Fonctionnalités implémentées

- **Comptes multi-profils** : client, fleuriste, cultivateur, décorateur, administrateur (rôles Symfony Security)
- **Catalogue de produits** : publication, modification, suppression, upload d'image
- **Recherche avancée** : mot-clé, catégorie, prix min/max, ville
- **Panier & commandes** : panier en session, validation, suivi de statut
- **Demandes de décoration** : publication par les clients, prise en charge par les décorateurs
- **Messagerie intégrée** : conversations privées entre utilisateurs
- **Géolocalisation** : bouton "Ma position" (API navigateur), recherche de professionnels par rayon (formule de Haversine)
- **Avis et évaluations** : notes 1 à 5 étoiles sur les professionnels
- **Administration complète** : tableau de bord, gestion des utilisateurs, produits, commandes, catégories

## Installation

### Prérequis
- PHP >= 8.2 avec extensions `ctype`, `iconv`, `pdo_mysql`
- Composer
- MySQL 8 (ou MariaDB)
- Symfony CLI (recommandé, facultatif)

### Étapes

```bash
# 1. Installer les dépendances
composer install

# 2. Configurer la base de données dans .env
# DATABASE_URL="mysql://user:password@127.0.0.1:3306/floraconnect?serverVersion=8.0.32&charset=utf8mb4"

# 3. Créer la base de données et le schéma
php bin/console doctrine:database:create
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate

# 4. (Optionnel) Charger les données de démonstration
composer require --dev doctrine/doctrine-fixtures-bundle
php bin/console doctrine:fixtures:load

# 5. Lancer le serveur de développement
symfony server:start
# ou
php -S localhost:8000 -t public/
```

### Comptes de démonstration (après chargement des fixtures)

| Rôle | Email | Mot de passe |
|---|---|---|
| Admin | admin@floraconnect.test | admin1234 |
| Fleuriste | fleuriste@floraconnect.test | fleur1234 |
| Cultivateur | cultivateur@floraconnect.test | culture1234 |
| Décorateur | decorateur@floraconnect.test | decor1234 |
| Client | client@floraconnect.test | client1234 |

## Structure du projet

```
src/
  Entity/          Entités Doctrine (User, Product, Order, DecorationRequest, Message, Review...)
  Repository/       Requêtes (recherche avancée, géolocalisation, conversations...)
  Controller/       Logique métier (produits, commandes, messagerie, admin...)
  Security/         Authentification par formulaire
  DataFixtures/      Données de démonstration
templates/          Vues Twig (une par fonctionnalité)
public/css/style.css Feuille de style (thème floral, responsive)
public/js/main.js   Interactions front (menu mobile, géolocalisation, chat...)
```

## Prochaines étapes suggérées

- Ajouter les migrations Doctrine (`doctrine:migrations:diff`) une fois la base connectée
- Écrire des tests fonctionnels (PHPUnit + Symfony test client)
- Ajouter la validation des formulaires via Symfony Form + Validator pour un contrôle plus robuste
- Prévoir la version mobile Flutter mentionnée dans le cahier des charges, si toujours souhaitée
