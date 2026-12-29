# CommunityHub — Plateforme Blog, Forum & Ateliers

Application web sécurisée développée avec **Symfony 7.4 LTS**, **Doctrine ORM**, **MariaDB** et **Bootstrap 5** dans le cadre du module *Développement des applications sécurisées*.

---

## 1. Présentation du projet

**CommunityHub** est une plateforme communautaire dédiée au partage de connaissances techniques et à l'organisation d'ateliers pratiques. Elle réunit trois espaces complémentaires :
- Un **Blog éditorial** illustré et classé par catégories.
- Un **Forum d'entraide** avec sujets, réponses et marquage de solutions.
- Un **Catalogue d'Ateliers & Événements** (en ligne ou en présentiel, gratuits ou payants) avec **réservation en ligne**, gestion des places et suivi de statut.

## 2. Objectifs

- Mettre en œuvre une architecture MVC propre et maintenable avec Symfony.
- Modéliser une base de données relationnelle normalisée (7 entités, 6 entités métier hors `User`).
- Appliquer les bonnes pratiques de sécurité **OWASP Top 10** (SQLi, XSS, CSRF, IDOR, upload sécurisé, brute-force).
- Proposer une interface moderne, responsive et accessible (espace Client + Dashboard Administrateur indépendant).
- Garantir la fiabilité par des tests unitaires et fonctionnels PHPUnit.

## 3. Fonctionnalités

### Espace Client (Frontend)
- **Authentification & Profil** : inscription validée, connexion/déconnexion CSRF, protection anti brute-force (`login_throttling`), modification du profil et du mot de passe, historique des réservations.
- **Blog** : consultation des articles publiés, recherche par mots-clés, filtre par catégorie, pagination, compteur de vues.
- **Forum** : consultation, recherche, filtres (catégorie, statut), création de sujets, publication de réponses, marquage *Résolu* / *Meilleure réponse*.
- **Catalogue des Ateliers & Réservations** : recherche, filtres (catégorie, format, tarif), tri, pagination, affichage des places restantes, réservation avec contrôle de capacité, récapitulatif et annulation (isolée par utilisateur).

### Espace Administrateur (Dashboard indépendant `/admin`)
- **Tableau de bord** : KPI réels issus de MariaDB (clients, ateliers, réservations totales/en attente/confirmées/annulées, revenus confirmés) + graphique interactif Chart.js.
- **CRUD complet sur toutes les entités** : Catégories, Articles, Ateliers, Modération Forum, Réservations (confirmer/refuser/annuler), Clients (profil, historique, activation/désactivation).
- **Upload sécurisé d'images** : ajout, prévisualisation avant envoi, remplacement et suppression pour les articles et ateliers.

## 4. Technologies utilisées

- **Backend** : PHP 8.3, Symfony 7.4 LTS
- **ORM & Base de données** : Doctrine ORM 3, Doctrine Migrations, MariaDB 10.11
- **Frontend** : Twig, HTML5, CSS3, JavaScript, Bootstrap 5.3, Bootstrap Icons, Chart.js
- **Sécurité** : Symfony Security, Voters, UserChecker, Rate Limiter
- **Tests** : PHPUnit 12, Symfony BrowserKit
- **Conteneurisation** : Docker & Docker Compose (Apache, PHP 8.3, MariaDB, phpMyAdmin)

## 5. Prérequis

- [Docker](https://www.docker.com/) & Docker Compose (recommandé)
- *Ou en local* : PHP >= 8.3 (`pdo_mysql`, `intl`, `zip`, `gd`), Composer 2, MariaDB 10.11 / MySQL 8, Git.

## 6. Installation

```bash
git clone <url-du-depot> CommunityHub
cd CommunityHub

# Démarrer les conteneurs (Apache/PHP, MariaDB, phpMyAdmin)
docker compose up -d --build

# Installer les dépendances PHP (si vendor/ absent)
docker exec communityhub_app composer install
```

## 7. Configuration de la base de données

Les valeurs par défaut pour Docker sont dans `.env`. Pour personnaliser vos identifiants sans les versionner, créez un fichier `.env.local` (ignoré par Git) :

```dotenv
APP_SECRET=votre_cle_secrete_aleatoire
DATABASE_URL="mysql://communityhub:communityhub_secret@db:3306/communityhub?serverVersion=10.11.2-MariaDB&charset=utf8mb4"
```

## 8. Exécution des migrations

```bash
docker exec communityhub_app php bin/console doctrine:migrations:migrate --no-interaction
```

## 9. Création du compte administrateur et des données de démo

```bash
docker exec communityhub_app php bin/console doctrine:fixtures:load --no-interaction
```

## 10. Lancement du serveur

Avec Docker Compose, l'application est immédiatement accessible :
- **Application Client** : http://localhost:8080
- **Dashboard Admin** : http://localhost:8080/admin
- **phpMyAdmin** : http://localhost:8081 (`serveur: db`, `utilisateur: communityhub`, `mot de passe: communityhub_secret`)

## 11. Comptes de démonstration

| Rôle | Email | Mot de passe |
| :--- | :--- | :--- |
| **Administrateur** | `admin@communityhub.local` | `Admin1234!` |
| **Client (Alice)** | `alice@communityhub.local` | `Client1234!` |
| **Client (Bob)** | `bob@communityhub.local` | `Client1234!` |

## 12. Arborescence du projet

```text
CommunityHub/
├── config/                 # Configuration Symfony (security.yaml, framework.yaml, services.yaml)
├── docker/php/             # Dockerfile, vhost.conf (uploads durcis), php.ini
├── migrations/             # Migrations Doctrine versionnées
├── public/
│   ├── assets/             # CSS & JS personnalisés (prévisualisation upload, confirmations)
│   └── uploads/            # Fichiers uploadés (articles/, events/)
├── src/
│   ├── Controller/
│   │   ├── Admin/          # DashboardController & CRUDs Admin
│   │   └── Front/          # Home, Blog, Forum, Event, Reservation, Profile, Security
│   ├── DataFixtures/       # AppFixtures
│   ├── Entity/             # User, Category, Article, ForumTopic, ForumPost, Event, Reservation
│   ├── EventSubscriber/    # SecurityHeadersSubscriber
│   ├── Form/               # Formulaires Client et Admin
│   ├── Repository/         # Requêtes DQL/QueryBuilder paramétrées
│   ├── Security/           # UserChecker & Voters (ReservationVoter, ForumTopicVoter)
│   └── Service/            # FileUploaderService, ReservationManager, DashboardStatsService
├── templates/
│   ├── admin/              # Layout indépendant et vues Admin
│   ├── bundles/TwigBundle/Exception/ # Pages 403, 404, erreur générique
│   └── front/              # Vues Client
├── tests/                  # Tests Unitaires et Fonctionnels (PHPUnit)
└── docker-compose.yml
```

## 13. Fonctionnement de Git

- **`main`** : branche stable prête pour la production et la démonstration.
- **`develop`** : branche d'intégration des fonctionnalités.
- Convention de commits utilisée : `chore:`, `feat:`, `security:`, `test:`, `docs:`.

## 14. Mesures de sécurité implémentées (OWASP Top 10)

1. **Injections SQL** : utilisation exclusive de Doctrine ORM et de paramètres nommés (`setParameter`) dans tous les repositories.
2. **XSS** : échappement automatique Twig sur toutes les vues, aucun `|raw`, aucune utilisation de `innerHTML` dans le JS.
3. **CSRF** : jetons CSRF activés sur tous les formulaires et sur toutes les actions de suppression/modification (`POST` obligatoire).
4. **Contrôle d'accès & IDOR** : `access_control` strict sur `/admin` (`ROLE_ADMIN`), Voters Symfony (`ReservationVoter`, `ForumTopicVoter`) empêchant l'accès aux ressources d'un autre utilisateur, `UserChecker` bloquant les comptes désactivés.
5. **Upload sécurisé** : vérification du type MIME réel (`JPEG/PNG/WebP`), limite à 2 Mo, renommage aléatoire (`random_bytes`), exécution PHP désactivée dans `public/uploads` via Apache (`php_flag engine off`).
6. **Brute-force & Sessions** : `login_throttling` (5 tentatives / 15 min), cookies `HttpOnly`, `SameSite=Lax`, `Secure=auto`, en-têtes HTTP (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`).

---

## Scénario de démonstration (Soutenance)

1. **Client — Inscription & Connexion** : s'inscrire sur `/inscription` (montrer le rejet d'un mot de passe faible), puis se connecter avec `alice@communityhub.local`.
2. **Catalogue & Recherche** : aller sur `/ateliers`, filtrer par catégorie/format/tarif, trier et ouvrir un atelier.
3. **Réservation & Historique** : réserver 1 place, consulter le récapitulatif, puis aller dans *Mon compte → Mes réservations* et tester l'annulation.
4. **Blog & Forum** : consulter un article sur `/blog`, ouvrir un sujet sur `/forum` et publier une réponse.
5. **Sécurité (IDOR & Admin)** : tenter d'accéder à `/admin` avec Alice (page **403 personnalisée**), tenter d'accéder à la réservation de Bob via l'URL (page **403**).
6. **Administrateur** : se connecter avec `admin@communityhub.local` → présenter les statistiques & le graphique du Dashboard `/admin`, créer/modifier un atelier avec upload + prévisualisation d'image, valider une réservation, désactiver un compte client.

## Tests & Déploiement en production

### Lancer les tests automatisés
```bash
docker exec -e APP_ENV=test communityhub_app php bin/phpunit
```

### Checklist Production
- Définir `APP_ENV=prod` et `APP_DEBUG=0` dans `.env.local`.
- Générer un `APP_SECRET` fort et activer HTTPS (TLS).
- Exécuter `composer install --no-dev --optimize-autoloader` et `php bin/console cache:clear --env=prod`.
- Sauvegarder régulièrement MariaDB :
  ```bash
  docker exec communityhub_db mariadb-dump -u communityhub -pcommunityhub_secret communityhub > backup.sql
  ```
