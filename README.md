# Vite & Gourmand

Vite & Gourmand est un traiteur installé à Bordeaux depuis 25 ans, dirigé par Julie et José. L'entreprise prépare des menus pour tous types d'événements et les adapte aux occasions de l'année : Noël, Pâques, repas classiques ou événements d'entreprise. Jusqu'ici, ses menus étaient envoyés par mail à ses habitués. Elle souhaite aujourd'hui gagner en visibilité et les proposer à un public plus large.

Cette application web permet de consulter les menus de Vite & Gourmand et de les commander en ligne. Je l'ai réalisée dans le cadre de l'ECF (évaluation en cours de formation) du titre professionnel Développeur Web et Web Mobile, préparé avec Studi.

**Technologies** : PHP 8.4, Symfony 7.4, MariaDB 11.8, MongoDB 8.0, Bootstrap 5.3, Docker.

**Sites en ligne**

- Préproduction : https://devnicolas.alwaysdata.net/vg-preprod/
- Production : https://devnicolas.alwaysdata.net/vg-prod/

## Prérequis

Sous Windows :

- WSL 2 avec la distribution Ubuntu ;
- Docker Desktop, avec l'intégration WSL activée pour Ubuntu (*Settings > Resources > WSL integration*) ;
- Git, dans Ubuntu.

Toutes les commandes se lancent dans le terminal d'Ubuntu. L'image PHP suppose que le compte Ubuntu porte le numéro 1000 : le vérifier avec `id -u`. Les détails et les raisons de ces choix sont expliqués dans [l'environnement de travail](docs/04-environnement.md).

## Installation en local

Voici les commandes essentielles. La procédure complète, avec les explications et les vérifications, se trouve dans [l'installation en local](docs/04-environnement.md#installation-en-local).

1. Cloner le dépôt dans Ubuntu, et non sur le disque Windows (`/mnt/c/…`), où les pages seraient beaucoup plus lentes :

```bash
mkdir -p ~/projets && cd ~/projets
git clone https://github.com/NicolasMiguelRG/vite_gourmand.git
cd vite_gourmand
```

2. Créer le fichier `.env.local` à la racine du projet, avec ce contenu :

```dotenv
DATABASE_URL="mysql://app:app_local@database:3306/vite_gourmand?serverVersion=11.8.0-MariaDB&charset=utf8mb4"
MONGODB_URL="mongodb://app:app_local@mongodb:27017"
MAILER_DSN="smtp://mailer:1025"
APP_SECRET=
```

Coller après `APP_SECRET=` une clé générée par `openssl rand -hex 16`, puis réserver le fichier à son propriétaire :

```bash
chmod 600 .env.local
```

3. Construire l'image PHP et lancer les conteneurs :

```bash
docker compose up -d --build
```

4. Installer les bibliothèques PHP et les dépendances JavaScript :

```bash
docker compose exec -u www-data php composer install
```

5. Compiler les styles :

```bash
docker compose exec -u www-data php php bin/console sass:build
```

6. Créer la base de données, la remplir avec les données de démonstration, puis copier les commandes dans MongoDB :

```bash
docker compose exec -T database mariadb -u app -papp_local vite_gourmand < sql/01-creation.sql
docker compose exec -T database mariadb -u app -papp_local vite_gourmand < sql/02-insertion.sql
docker compose exec -u www-data php php bin/console app:nosql:resynchroniser
```

7. Ouvrir le site sur http://localhost:8080. Les mails envoyés par l'application s'affichent dans Mailpit, sur http://localhost:8025.

Pour arrêter les conteneurs sans effacer les données : `docker compose down`.

## Comptes de démonstration

Ces comptes sont créés par le fichier `sql/02-insertion.sql`. Ils existent **en local et en préproduction uniquement** : leurs mots de passe étant publics, la production utilise d'autres comptes, dont les mots de passe ne sont pas publiés.

| Rôle | Prénom et nom | Adresse mail | Mot de passe | Remarque |
|---|---|---|---|---|
| Administrateur | José Martin | `jose.martin@example.com` | `Admin#Vite2026` | — |
| Employé | Julie Bernard | `julie.bernard@example.com` | `Employe#Vite2026` | — |
| Employé | Thomas Petit | `thomas.petit@example.com` | `Ancien#Vite2026` | Compte désactivé : la connexion doit être refusée |
| Utilisateur | Marie Dupont | `marie.dupont@example.com` | `Bordeaux#Vite2026` | Adresse à Bordeaux |
| Utilisateur | Lucas Moreau | `lucas.moreau@example.com` | `Merignac#Vite2026` | Adresse à Mérignac (frais de livraison) |

Les adresses utilisent le domaine `example.com`, réservé aux exemples : aucun mail ne peut partir vers une vraie personne.

## Structure du dépôt

Cette section présente l'organisation du dépôt : le rôle des principaux dossiers du projet Symfony, l'emplacement des fichiers SQL, le rangement de la documentation et de ses images, ainsi que la convention de nommage des fichiers. Elle permet de savoir où trouver et où ranger chaque fichier.

```
vite_gourmand/
├── .github/
│   ├── ISSUE_TEMPLATE/    ← modèle de carte « user story »
│   └── workflows/         ← pipelines GitHub Actions : ci.yml (vérifications), deploiement.yml (mise en ligne)
├── assets/                ← fichiers servis au navigateur : JavaScript, styles Sass (app.scss + pages/ : un fichier par page), polices, images
├── bin/                   ← exécutables : console de Symfony, PHPUnit
├── config/                ← configuration de Symfony et de ses bundles (base de données, sécurité, mails, routes)
├── docker/
│   └── php/Dockerfile     ← image PHP 8.4 + Apache de l'environnement local
├── docs/                  ← documentation du projet (détaillée plus bas)
├── public/                ← racine web : seul dossier accessible depuis le navigateur (index.php)
│   ├── uploads/menus/     ← photos des menus (démonstration, puis envoyées par les employés)
│   └── uploads/plats/     ← photos des plats (démonstration, puis envoyées par les employés)
├── sql/
│   ├── 01-creation.sql    ← création des tables (écrit à la main)
│   └── 02-insertion.sql   ← données de démonstration
├── src/
│   ├── Command/           ← commandes console (ex. app:nosql:resynchroniser)
│   ├── Controller/        ← contrôleurs : reçoivent la requête et renvoient la page
│   ├── Dto/               ← données saisies dans un formulaire, contrôlées avant d'être utilisées (ex. contact, inscription)
│   ├── Entity/            ← entités Doctrine (tables de la base)
│   ├── Form/              ← formulaires Symfony : champs, types et libellés
│   ├── Repository/        ← requêtes vers la base
│   ├── Security/           ← vérifications faites à la connexion (ex. compte désactivé ou non confirmé)
│   ├── Service/           ← logique métier réutilisable (ex. synchronisation NoSQL, liens envoyés par mail)
│   └── Twig/              ← fonctions ajoutées aux vues Twig (ex. horaires() pour le pied de page)
├── templates/             ← vues Twig : base.html.twig, partials/ (navigation, pied de page), un dossier par page (ex. accueil/), mails/ (textes des mails), pages d'erreur
├── tests/                 ← tests automatisés
├── translations/          ← traductions et textes remplaçant ceux de Symfony (ex. message d'erreur de connexion)
├── compose.yaml           ← conteneurs Docker : PHP + Apache, MariaDB, MongoDB, Mailpit
└── README.md
```

Les dossiers `vendor/` (bibliothèques PHP), `var/` (cache et journaux) et `assets/vendor/` (bibliothèques JavaScript) ne sont pas versionnés : ils sont créés à l'installation.

### Documentation et images

```
docs/
├── 01-gestion-projet.md … 09-manuel-utilisation.md   ← documents numérotés dans l'ordre de lecture
├── recherches-anglophones.md
├── veille-securite.md
├── diagrammes/        ← sources des diagrammes : PlantUML (.puml) et Mocodo (.mcd)
├── images/            ← un sous-dossier par document
│   ├── charte-graphique/
│   ├── conception/
│   ├── deploiement/
│   └── gestion-projet/
└── pdf/               ← exports PDF (ex. charte graphique)
```

**Rangement des images** : chaque document a son propre sous-dossier dans `docs/images/`, qui porte le nom du document sans son numéro. Par exemple, une capture de `07-deploiement.md` va dans `docs/images/deploiement/`. On retrouve ainsi tout de suite le document qui utilise une image.

**Diagrammes** : la source est rangée dans `docs/diagrammes/` et l'image exportée dans `docs/images/conception/`, sous le même nom (ex. `sequence-commander-menu.puml` → `sequence-commander-menu.png`).

**Nommage des fichiers** : minuscules, mots séparés par des tirets, sans accent ni espace, pour éviter les problèmes d'adresse et de différence de casse entre Windows et Linux. Les maquettes commencent par `wireframe-` ou `mockup-`, puis indiquent la page, l'écran et, si besoin, l'état (ex. `mockup-commande-mobile-etape-2.png`).

## Documentation

| Document | Contenu |
|---|---|
| [Gestion de projet](docs/01-gestion-projet.md) | Méthode, jalons, branches et pull requests |
| [Cahier des charges](docs/02-cahier-des-charges.md) | Besoins et user stories |
| [Choix techniques](docs/03-choix-techniques.md) | Technologies retenues et leurs raisons |
| [Environnement de travail](docs/04-environnement.md) | Poste, outils, conteneurs Docker et installation complète |
| [Conception](docs/05-conception.md) | Diagrammes, modèles de données et base non relationnelle |
| [Sécurité](docs/06-securite.md) | Mesures de sécurité de l'application |
| [Déploiement](docs/07-deploiement.md) | Hébergement, mise en ligne et CI/CD |
| [Charte graphique](docs/08-charte-graphique.md) | Couleurs, typographies, wireframes et mockups |
| [Manuel d'utilisation](docs/09-manuel-utilisation.md) | Utilisation de l'application selon le rôle |
| [Veille sécurité](docs/veille-securite.md) | Veille sur les failles et les mises à jour |
| [Recherches anglophones](docs/recherches-anglophones.md) | Sources en anglais consultées pendant le projet |

Suivi des tâches : [tableau GitHub Projects](https://github.com/users/NicolasMiguelRG/projects/2/views/1).