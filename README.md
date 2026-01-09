# TP Symfony - Recettes de Cuisine

## Description

Application Symfony de gestion de recettes de cuisine permettant de créer, consulter, modifier et noter des recettes.

## Entités et Relations

-   **User** : Utilisateurs avec authentification
-   **Recipes** : Recettes créées par les utilisateurs
-   **Ingredients** : Ingrédients utilisés dans les recettes
-   **Steps** : Étapes de préparation des recettes
-   **Reviews** : Avis et notes (1-5) sur les recettes

Relations :

-   User → Recipes (OneToMany, author)
-   User → Reviews (OneToMany, author)
-   Recipes ↔ Ingredients (ManyToMany)
-   Recipes → Steps (OneToMany)
-   Recipes → Reviews (OneToMany)

## Features Obligatoires

### Authentification

-   Système d'authentification complet (login/registration)
-   3 rôles : ROLE_ADMIN, ROLE_USER, ROLE_BANNED
-   Hiérarchie des rôles configurée

### Affichage Dynamique

-   Navbar affichant le nom complet de l'utilisateur connecté
-   Boutons login/logout selon le statut de connexion
-   Accès admin réservé aux ROLE_ADMIN
-   Profil utilisateur pour les ROLE_USER
-   Blocage des utilisateurs ROLE_BANNED (BannedUserSubscriber)

### CRUD

-   CRUD complet pour les recettes avec gestion des étapes
-   CRUD des ingrédients (réservé aux admins)
-   Système de reviews avec notation 1-5
-   Sécurisation : vérification de l'auteur pour édition/suppression

### Fixtures

-   Fixtures PHP avec UserPasswordHasher
-   3 utilisateurs de test (admin, user, banned)
-   Recettes de démonstration avec ingrédients, étapes et reviews

### Sécurité

-   CSRF protection sur tous les formulaires
-   Vérification des droits sur les routes et contrôleurs
-   Contraintes de validation sur les formulaires
-   Access control dans security.yaml

## Features Avancées

### Recherche

-   Moteur de recherche de recettes par nom, ingrédient ou auteur
-   Support de la recherche sur nom complet (prénom + nom)

### Autocomplete Ingrédients

-   Système d'autocomplete pour ajouter des ingrédients aux recettes
-   Recherche en temps réel via API
-   Création automatique d'ingrédients inexistants
-   Navigation au clavier (flèches, Enter, Escape)
-   Gestion AJAX sans rechargement de page

### Panel Admin

-   Dashboard avec statistiques (recettes, utilisateurs, ingrédients)
-   Gestion des utilisateurs (toggle ADMIN/BANNED, suppression)
-   Protection contre l'auto-suppression

### API REST

-   `/api/ingredients/search` : Recherche d'ingrédients
-   `/api/ingredients/create` : Création d'ingrédients
-   `/recipes/{id}/ingredients/add` : Ajout d'ingrédient à une recette
-   `/recipes/{id}/ingredients/{id}/remove` : Retrait d'ingrédient

### Chatbot IA (OpenAI)

-   Assistant culinaire intégré avec GPT-5-nano
-   Function calling pour accès à la base de données
-   Tools disponibles :
    -   `search_recipes` : Recherche de recettes
    -   `get_recipe_details` : Détails complets d'une recette
    -   `list_all_recipes` : Liste toutes les recettes
    -   `get_ingredients_list` : Liste tous les ingrédients
-   Historique de conversation persistant par utilisateur (localStorage)
-   Restriction aux sujets culinaires uniquement
-   Protection contre les boucles infinies de récursion
-   Bouton de réinitialisation de l'historique

## Technologies

-   Symfony 7
-   Doctrine ORM
-   PostgreSQL
-   Bootstrap 5
-   OpenAI API (GPT-5-nano)
-   JavaScript (Vanilla)
-   Twig

## Installation

```bash
# Cloner le projet
git clone [repository-url]

# Installer les dépendances
composer install

# Configurer la base de données
# Éditer .env.local avec DATABASE_URL et OPENAI_API_KEY

# Créer la base de données
php bin/console doctrine:database:create

# Exécuter les migrations
php bin/console doctrine:migrations:migrate

# Charger les fixtures
php bin/console doctrine:fixtures:load

# Lancer le serveur
symfony server:start
```

## Comptes de Test

-   Admin : `admin@example.com` / `admin123`
-   User : `user@example.com` / `user123`
-   Banned : `banned@example.com` / `banned123`

## Configuration OpenAI

Ajouter dans `.env.local` :

```
OPENAI_API_KEY=sk-votre-clé-api-ici
```
