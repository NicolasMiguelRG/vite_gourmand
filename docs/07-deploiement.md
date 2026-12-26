# Déploiement

## Démarche

Le projet fonctionne dans trois environnements, avec les mêmes versions partout :

| Environnement | Où | Branche | Rôle |
|---|---|---|---|
| Local | Mon poste, conteneurs Docker (voir [04-environnement.md](04-environnement.md)) | Branche de travail issue de `dev` | Développer et tester chaque fonctionnalité |
| Préproduction | alwaysdata | `dev` | Vérifier en conditions réelles ce qui a été fusionné, avant la production |
| Production | alwaysdata | `main` | Le site utilisé par les clients |

Le choix d'alwaysdata est justifié dans [03-choix-techniques.md](03-choix-techniques.md). Cette partie décrit comment l'hébergement est configuré. Aucun mot de passe n'y figure : ils sont rangés dans mon gestionnaire de mots de passe et, sur le serveur, ils sont écrits dans le fichier `.env.local` de chaque site (voir « Étapes »).

## Hébergement alwaysdata

### Offre

Le compte `devnicolas` est passé de l'offre gratuite à l'offre **Small** (50 Go de disque, 1 Go de mémoire, 1 processeur), en abonnement mensuel à 6 € HT.

L'offre gratuite ne convenait pas, pour trois raisons :

- **la mémoire** : 256 Mo, trop peu pour Symfony ;
- **les bases distantes** : le règlement de l'offre gratuite interdit de se connecter à une base de données distante. Or l'application se connecte à MongoDB Atlas ;
- **l'usage commercial** : l'offre gratuite ne peut pas héberger le site d'une entreprise. Vite & Gourmand vend des menus.

Pour ce projet, l'hébergement est sur mon compte de prestataire. Pour un vrai client, j'ouvrirais un compte dédié, au nom du client : il paierait l'abonnement et garderait l'accès s'il changeait de prestataire. Ce compte séparé améliorerait aussi la sécurité, car alwaysdata isole les sites au niveau du compte, pas au niveau de chaque site.

### PHP et extension mongodb

La version de PHP est réglée sur **8.4** pour tout le compte (**Environnement > PHP**). alwaysdata applique alors automatiquement la dernière version corrigée de la branche 8.4 : le compte était en **8.4.28** le 29 novembre 2026, la version qui corrige les failles publiées le 19 novembre.

L'extension PHP `mongodb` n'est pas fournie par alwaysdata. Je l'ai compilée sur le serveur, en SSH, depuis mon dossier personnel :

```bash
cd ~
ad_install_pecl mongodb
```

La commande a produit le fichier `/home/devnicolas/mongodb-8.4.so`, en version **2.5.9** (celle qui corrige la faille CVE-2026-135133, comme en local). Je l'ai déclarée dans le champ **php.ini personnalisé** de **Environnement > PHP** :

```ini
extension=/home/devnicolas/mongodb-8.4.so
```

Vérifications :

```bash
php -v | head -n 1                                   # PHP 8.4.28
php --ri mongodb | grep -i "extension version"       # MongoDB extension version => 2.5.9
```

Points à retenir :

- l'extension est compilée pour PHP 8.4 : elle devra être recompilée si le compte passe à une autre version majeure de PHP ;
- le champ **php.ini personnalisé** de chaque site doit rester vide : s'il est rempli, les réglages du menu Environnement ne s'appliquent plus à ce site, et l'extension ne serait plus chargée.

### Bases de données

Le serveur de bases du compte a été migré vers **MariaDB 11.8** (**Avancé > Migrations** : test de la migration, puis migration, le 29 novembre 2026). La version installée est **11.8.9**, la même qu'en local.

- Hôte : `mysql-devnicolas.alwaysdata.net`
- Port : `3306`

Chaque environnement a sa propre base et son propre utilisateur :

| Environnement | Base | Utilisateur | Droits |
|---|---|---|---|
| Préproduction | `devnicolas_vg_preprod` | `devnicolas_preprod` | Tous les droits sur sa base, aucun sur l'autre |
| Production | `devnicolas_vg_prod` | `devnicolas_prod` | Tous les droits sur sa base, aucun sur l'autre |

Deux bases séparent les données : les tests faits en préproduction ne touchent jamais les commandes des clients. Deux utilisateurs limitent les dégâts en cas de fuite : si le mot de passe de la préproduction est découvert, il n'ouvre pas la base de production. L'utilisateur principal du compte, `devnicolas`, a accès à toutes les bases. Il me sert seulement à l'administration, jamais à l'application.

J'ai vérifié cette séparation en SSH :

```bash
# L'utilisateur de préproduction ouvre sa base : 11.8.9-MariaDB
mysql -h mysql-devnicolas.alwaysdata.net -u devnicolas_preprod -p devnicolas_vg_preprod -e "SELECT VERSION();"

# Il ne peut pas ouvrir la base de production : ERROR 1044 (Access denied)
mysql -h mysql-devnicolas.alwaysdata.net -u devnicolas_preprod -p devnicolas_vg_prod -e "SELECT VERSION();"
```

Les mots de passe font 32 caractères aléatoires, uniquement des lettres et des chiffres. Ils sont écrits dans l'adresse de connexion `DATABASE_URL`, où des caractères comme `@`, `:`, `/` ou `#` ont un sens et casseraient la connexion.

Deux options de sécurité des utilisateurs ne sont pas activées :

- **Connexion SSL requise** : il faudrait régler Doctrine pour se connecter en SSL. L'application et la base tournent toutes les deux chez alwaysdata ; c'est une amélioration possible ;
- **Adresse IP autorisée** : il faudrait l'adresse IP des serveurs web qui font tourner les sites. Une mauvaise adresse couperait l'application de sa base.

### Sites

| Environnement | Adresse | Répertoire racine | PHP |
|---|---|---|---|
| Préproduction | https://devnicolas.alwaysdata.net/vg-preprod/ | `vite_gourmand/preprod/public/` | 8.4 |
| Production | https://devnicolas.alwaysdata.net/vg-prod/ | `vite_gourmand/prod/public/` | 8.4 |

Le répertoire racine de chaque site est le dossier `public/` du projet, comme en local. Le serveur web ne sert que ce dossier : `.env.local`, `config/` ou `src/` ne sont jamais accessibles depuis le navigateur. La version de PHP est choisie explicitement (8.4) plutôt que « version par défaut », pour qu'un changement de la version par défaut du compte ne modifie pas les sites.

**Pourquoi des chemins plutôt que des sous-domaines :** un compte alwaysdata reçoit une seule adresse, `devnicolas.alwaysdata.net`. alwaysdata refuse d'y créer des sous-domaines (`preprod.devnicolas.alwaysdata.net`). Pour un projet de formation, j'utilise donc l'adresse fournie par l'hébergeur, avec un chemin par environnement. Pour un vrai client, j'achèterais un nom de domaine à son nom, avec un sous-domaine pour la préproduction ; changer d'adresse ne demanderait aucune modification du code, seulement les réglages du site chez alwaysdata.

J'ai vérifié chaque site avec un fichier `index.php` temporaire qui affichait les versions de PHP et de l'extension (`PHP 8.4.28 - mongodb 2.5.9` sur les deux adresses), puis je l'ai supprimé : il donnait à n'importe quel visiteur des informations utiles à un attaquant.

### Protection de la préproduction

La préproduction est en ligne, mais elle ne s'adresse pas au public : elle sert à tester du code récent, qui peut encore contenir des erreurs ou des failles. Je l'ai donc protégée par une **authentification HTTP** : le navigateur demande un nom d'utilisateur et un mot de passe avant d'afficher la moindre page. Les robots des moteurs de recherche ne peuvent pas passer cette étape. Par précaution, le serveur envoie aussi l'en-tête `X-Robots-Tag: noindex, nofollow`, qui demande de ne pas indexer les pages.

Le mot de passe est enregistré sous forme d'empreinte bcrypt, dans un fichier rangé hors du dossier du projet (le déploiement ne l'écrase pas, et il n'est pas accessible depuis le navigateur) :

```bash
mkdir -p ~/protection
htpasswd -c -B ~/protection/vg-preprod.htpasswd preprod
```

La protection est déclarée dans le champ **Directives supplémentaires du virtual host** du site de préproduction :

```apache
<Directory "/home/devnicolas/vite_gourmand/preprod/">
    AuthType Basic
    AuthName "Preproduction Vite et Gourmand"
    AuthUserFile "/home/devnicolas/protection/vg-preprod.htpasswd"
    Require valid-user
    Header set X-Robots-Tag "noindex, nofollow"
</Directory>
```

Vérification avec `curl` : sans le bon mot de passe, le serveur répond `401` ; avec le bon mot de passe, il répond `200` avec l'en-tête `x-robots-tag: noindex, nofollow`.

Pour changer ce mot de passe, la même commande est lancée **sans l'option `-c`**, qui recréerait le fichier en effaçant son contenu :

```bash
htpasswd -B ~/protection/vg-preprod.htpasswd preprod
```

La production n'est pas protégée : c'est le site destiné aux clients, et le lien demandé pour l'évaluation.

### Accès SSH

L'accès SSH au compte fonctionne :

```bash
ssh devnicolas@ssh-devnicolas.alwaysdata.net
```

Il a servi à compiler l'extension `mongodb`, à vérifier les bases et les sites, et à installer chaque site (voir « Étapes »). Le déploiement continu l'utilise avec une clé SSH dédiée, rangée dans les secrets de GitHub (voir « CI/CD »). Le serveur SSH interdit de laisser des programmes tourner en arrière-plan : pour des tâches régulières, alwaysdata propose ses tâches planifiées.

## Services externes

### MongoDB Atlas

La base non relationnelle de la préproduction et de la production est un **cluster gratuit** de MongoDB Atlas, nommé `vite-gourmand`. Il est hébergé chez AWS, dans la région **Paris (eu-west-3)** : les données restent en France. Il fonctionne en **MongoDB 8.0**, la même version majeure que le conteneur local (`mongo:8.0`) : 8.0.39 à la création, 8.0.40 le 21 décembre 2026, car Atlas applique lui-même les versions corrigées. Atlas ne permet qu'un cluster gratuit par projet : la préproduction et la production partagent donc ce cluster, chacune avec sa propre base et son propre utilisateur, comme sur alwaysdata.

| Base | Utilisateur | Droits |
|---|---|---|
| `vite_gourmand_preprod` | `vg_preprod` | lecture et écriture sur cette base uniquement |
| `vite_gourmand_prod` | `vg_prod` | lecture et écriture sur cette base uniquement |

Chaque utilisateur a un rôle `readWrite` limité à sa base, et son accès est restreint au cluster `vite-gourmand`. Les mots de passe ont été générés par Atlas (lettres et chiffres uniquement, car ils sont écrits dans l'adresse de connexion) et sont rangés dans mon gestionnaire de mots de passe.

À la création du cluster, Atlas a créé automatiquement un utilisateur avec le rôle `atlasAdmin` (tous les droits sur toutes les bases) et autorisé l'adresse IP de mon poste. L'application n'en a pas besoin : je les ai supprimés après avoir vérifié les deux nouveaux utilisateurs. Je garde l'administration du cluster par mon compte Atlas, protégé par une double authentification (application d'authentification).

**Accès réseau.** Seules deux adresses peuvent se connecter au cluster :

| Adresse | Serveur alwaysdata | Usage |
|---|---|---|
| `185.31.41.10/32` | `http21` | sites de préproduction et de production |
| `185.31.41.85/32` | `ssh1` | commandes lancées en SSH au déploiement (`app:nosql:resynchroniser`) |

Ces adresses sont indiquées dans **Avancé > Statut des serveurs**. Les requêtes sortantes d'un site passent par l'adresse de son serveur HTTP ; les commandes lancées en SSH partent du serveur SSH. Si alwaysdata déplace un jour le compte sur un autre serveur, il faudra mettre la liste à jour.

**Vérifications**, faites depuis le serveur SSH avec l'extension `mongodb`, sans passer par l'application :

- `vg_preprod` se connecte à sa base (`ping` → `ok = 1`), de même que `vg_prod` à la sienne ;
- `vg_preprod` ne peut pas écrire dans la base de production : `user is not allowed to do action [insert] on [vite_gourmand_prod.test]`.

**Adresse de connexion.** Dans le fichier `.env.local` de chaque site (jamais dans le dépôt) :

```bash
MONGODB_URL="mongodb+srv://vg_preprod:<mot de passe>@vite-gourmand.2cj0clh.mongodb.net/?connectTimeoutMS=2000&serverSelectionTimeoutMS=3000"
MONGODB_DB=vite_gourmand_preprod
```

En production : `vg_prod` et `vite_gourmand_prod`. Les deux paramètres de la fin limitent l'attente si Atlas ne répond pas : 2 secondes pour se connecter et 3 secondes pour trouver un serveur, au lieu de 10 et 30 secondes par défaut. Un refus de connexion d'Atlas échoue déjà en moins d'une seconde (mesuré) ; ces limites sont une précaution pour le cas où le réseau ne répond plus du tout, que je n'ai pas pu reproduire. Comme l'écriture dans MongoDB a lieu pendant certaines actions des utilisateurs (validation d'une commande, changement de statut), une panne d'Atlas ne doit pas les faire attendre longtemps.

### Envoi des mails

Les mails de la préproduction et de la production sont envoyés par le **serveur SMTP d'alwaysdata**, inclus dans l'offre :

| Réglage | Valeur |
|---|---|
| Serveur | `smtp-devnicolas.alwaysdata.net` |
| Port | `587` (STARTTLS) |
| Identifiant et adresse d'expédition | `devnicolas@alwaysdata.net` |

Dans le fichier `.env.local` de chaque site :

```bash
MAILER_DSN="smtp://devnicolas%40alwaysdata.net:<mot de passe>@smtp-devnicolas.alwaysdata.net:587"
```

Le `@` de l'identifiant est encodé en `%40`, pour ne pas être confondu avec le `@` qui sépare l'identifiant du serveur.

L'adresse mail avait le même mot de passe que l'accès SSH. Comme ce mot de passe va être écrit dans le `.env.local` des sites, une fuite aurait ouvert un accès SSH à tout le compte. Je lui ai donc donné **un mot de passe propre** (32 lettres et chiffres), et j'ai mis à jour mon portfolio, qui utilise la même adresse.

**Vérification.** J'ai envoyé un mail de test depuis Symfony par ce serveur (`mailer:test`, avec `MAILER_DSN` passé en variable d'environnement). Il est arrivé dans la boîte de réception de Gmail, et l'en-tête du message indique : **SPF PASS, DKIM PASS (domaine `alwaysdata.net`), DMARC PASS**. alwaysdata authentifie lui-même les mails envoyés depuis le domaine `alwaysdata.net`.

**Envoi direct, sans file d'attente.** Le pack `webapp` de Symfony envoyait les mails par le composant Messenger, dans une file d'attente : un mail n'y part que si un programme (`messenger:consume`) tourne en permanence pour la vider. J'ai retiré cette règle dans `config/packages/messenger.yaml` : les mails partent pendant le traitement de la page. C'est proportionné au volume d'un traiteur (quelques dizaines de mails par jour au plus), et il n'y a aucun programme permanent à faire tourner, surveiller et relancer à chaque déploiement. En cas d'échec d'envoi, l'erreur est enregistrée dans le journal sans annuler l'action (voir `05-conception.md`). La file d'attente, avec renvoi automatique, reste une évolution possible (voir `02-cahier-des-charges.md`).

**Limites assumées.** L'adresse `devnicolas@alwaysdata.net` est partagée avec mon portfolio, et le domaine `alwaysdata.net` avec les autres clients d'alwaysdata. Pour un vrai client, j'utiliserais une adresse sur son propre nom de domaine (par exemple `contact@vite-et-gourmand.fr`), authentifiée par SPF et DKIM. Aucune limite d'envoi n'est indiquée dans la documentation d'alwaysdata : à vérifier auprès du support si le volume augmente.  Le 26 décembre 2026, un mail de test du formulaire de contact de la production est arrivé dans les indésirables de Gmail. L'adresse d'expédition partagée peut en être une cause : un nom de domaine propre au client permettrait de construire sa propre réputation d'envoi.

### Nom de domaine

Je n'ai pas acheté de nom de domaine pour ce projet de formation : le site utilise l'adresse fournie par alwaysdata (voir « Sites »).

Ce choix a changé le service d'envoi des mails. J'avais prévu **Brevo**, mais Brevo ne peut authentifier qu'un domaine que l'on possède. Sans domaine, il remplace l'adresse d'expédition par une adresse en `@brevosend.com`, et les mails risquent d'être classés en indésirables. Le SMTP d'alwaysdata, lui, envoie des mails authentifiés depuis `alwaysdata.net`, sans domaine ni compte supplémentaire. Avec un nom de domaine, Brevo redeviendrait un bon choix (300 mails par jour gratuits, statistiques d'envoi).

## Étapes

Chaque site est installé **une seule fois, à la main**, en SSH. Ensuite, chaque mise à jour passe par la pipeline de déploiement (voir « CI/CD »). Les commandes ci-dessous sont celles de la préproduction ; pour la production, il suffit de remplacer `preprod` par `prod` et la branche `dev` par `main`.

### 1. Récupérer le code

```bash
git clone -b dev https://github.com/NicolasMiguelRG/vite_gourmand.git ~/vite_gourmand/preprod
```

Le dépôt est public : le serveur le récupère en HTTPS, sans aucun identifiant. Le dossier de destination ne doit pas exister ou doit être vide, sinon `git clone` refuse de l'utiliser.

### 2. Créer le fichier `.env.local`

Ce fichier contient la configuration propre à chaque site, dont les mots de passe. Il n'est jamais dans le dépôt (il est ignoré par Git) et la pipeline n'y touche pas. Je le crée après la commande `umask 077`, pour que seul mon compte puisse le lire (droits `-rw-------`).

| Variable | Rôle | Préproduction / production |
|---|---|---|
| `APP_ENV` | Mode de Symfony | `prod` sur les deux sites : erreurs cachées aux visiteurs, cache optimisé |
| `APP_SECRET` | Clé utilisée par Symfony pour signer certaines données (jetons, liens) | Une clé différente par site, générée par `php -r 'echo bin2hex(random_bytes(16));'` |
| `DEFAULT_URI` | Adresse du site, pour les liens créés hors d'une page (mails, commandes de la console) | `https://devnicolas.alwaysdata.net/vg-preprod` / `…/vg-prod` |
| `DATABASE_URL` | Connexion à MariaDB | Utilisateur et base de l'environnement (voir « Bases de données ») |
| `MONGODB_URL` et `MONGODB_DB` | Connexion à MongoDB Atlas | Voir « MongoDB Atlas » |
| `MAILER_DSN` | Serveur d'envoi des mails | Voir « Envoi des mails » |

L'adresse de connexion à MariaDB a cette forme :

```bash
DATABASE_URL="mysql://devnicolas_preprod:<mot de passe>@mysql-devnicolas.alwaysdata.net:3306/devnicolas_vg_preprod?serverVersion=11.8.9-MariaDB&charset=utf8mb4"
```

Les secrets ne sont pas seulement dans `APP_SECRET` : les mots de passe sont aussi écrits **dans les adresses**, entre `:` et `@`. Pour relire le fichier sans afficher aucun secret, je masque les deux :

```bash
sed -E -e 's/:[^:@\/]+@/:***@/' -e 's/^(APP_SECRET=).*/\1***/' .env.local
```

### 3. Installer les dépendances et construire les fichiers du site

```bash
cd ~/vite_gourmand/preprod
composer install --no-dev --optimize-autoloader
php bin/console sass:build
php bin/console asset-map:compile
```

- `composer install --no-dev` installe uniquement les bibliothèques utiles au site, sans les outils de développement ; `--optimize-autoloader` accélère le chargement des classes. Comme `.env.local` indique `APP_ENV=prod`, les scripts lancés à la fin (vidage du cache, installation des fichiers JavaScript) s'exécutent en mode production.
- `sass:build` compile les fichiers SCSS de la charte en CSS.
- `asset-map:compile` copie les fichiers CSS, JavaScript et images dans `public/assets/`, avec une empreinte dans leur nom : quand un fichier change, son nom change, et les navigateurs ne gardent pas l'ancienne version en cache.

### 4. Créer les tables et insérer les données

```bash
mysql --default-character-set=utf8mb4 -h mysql-devnicolas.alwaysdata.net -u devnicolas_preprod -p devnicolas_vg_preprod < sql/01-creation.sql
mysql --default-character-set=utf8mb4 -h mysql-devnicolas.alwaysdata.net -u devnicolas_preprod -p devnicolas_vg_preprod < sql/02-insertion.sql
```

L'option `--default-character-set=utf8mb4` est indispensable : sans elle, le client `mysql` peut lire le fichier dans un autre encodage, et les accents sont abîmés en base. Résultat vérifié : 21 tables créées, et les données lues avec leurs accents (7 menus).

La pipeline ne modifie jamais la base. Si la structure des tables change, la modification est appliquée à la main, sur chaque base.

### 5. Remplir la base MongoDB

```bash
php bin/console app:nosql:resynchroniser
```

La base d'Atlas est vide au départ. Cette commande recopie dans MongoDB les commandes enregistrées dans MariaDB (voir `05-conception.md`) : `[OK] 8 commandes recopiées`, le nombre de commandes d'exemple. Elle prouve aussi que Symfony se connecte à Atlas depuis le serveur. Elle est à relancer après chaque réinitialisation des données.

### 6. Vérifier le site

- la page d'accueil s'affiche avec la charte (CSS, polices, logo) et les horaires lus en base ;
- une adresse inexistante (`/vg-preprod/page-inexistante`) affiche la page 404 personnalisée, sans aucune trace technique de Symfony : le mode production est bien actif ;
- le bouton « Revenir à l'accueil » mène à `…/vg-preprod/` : Symfony crée ses liens en tenant compte du chemin du site.

### Données de la production

La production contient le même jeu de démonstration que la préproduction, pour que le site soit utilisable dès l'évaluation. Mais les mots de passe des comptes de démonstration sont publics (ils sont dans le dépôt). En production, les 5 comptes ont donc **de nouvelles adresses et de nouveaux mots de passe** :

- les adresses utilisent une boîte Gmail créée pour le projet, avec un `+` suivi du prénom (`vitegourmand.demo+jose@gmail.com`, `+julie`…) : tous les mails arrivent dans la même boîte, ce qui permet de tester l'envoi réel. Les adresses en `example.com` du jeu de données ne reçoivent jamais de mail ;
- chaque mot de passe est généré par mon gestionnaire de mots de passe, et son empreinte est calculée par Symfony :

```bash
php bin/console security:hash-password
```

Les `UPDATE` sont tapés dans la session MariaDB, et non dans une commande du terminal : les empreintes contiennent des `$`, que le terminal remplacerait. Vérification : les 5 empreintes sont différentes et aucune empreinte publique du jeu de données ne reste dans la base de production.

La base de production a été remplie **avant** la première mise en production, pour que le site ne s'ouvre jamais sur une base vide. Si elle est réinitialisée un jour, il faut refaire ce remplacement, car `02-insertion.sql` contient les mots de passe publics. Un script dédié serait une amélioration.

### Mettre à jour les données de la production

La pipeline met à jour le code, jamais la base. Quand `sql/02-insertion.sql` change, je ne relance pas ce fichier sur la production : il est prévu pour une base vide, et il contient les mots de passe publics des comptes de démonstration. Je reporte seulement les lignes modifiées, avant de fusionner `dev` dans `main`.

**1. Relever les changements**, sur mon poste :

```bash
git diff main dev -- sql/
```

**2. Sauvegarder la base de production**, en SSH :

```bash
umask 077
mkdir -p ~/sauvegardes
mysqldump --default-character-set=utf8mb4 --single-transaction -h mysql-devnicolas.alwaysdata.net -u devnicolas_prod -p devnicolas_vg_prod > ~/sauvegardes/vg-prod-avant-126.sql
```

Le nom du fichier contient le numéro de la carte GitHub. La sauvegarde contient les empreintes des mots de passe : elle est rangée hors des dossiers des sites, et `umask 077` la rend lisible par mon seul compte. `--single-transaction` évite de bloquer le site pendant la copie. Je vérifie que la dernière ligne du fichier commence par `-- Dump completed`.

**3. Modifier les lignes dans une transaction**, dans la session MariaDB :

```sql
START TRANSACTION;
UPDATE plat SET nom = 'Salade de jeunes pousses' WHERE plat_id = 7;
SELECT plat_id, nom FROM plat WHERE plat_id = 7;
COMMIT;
```

Chaque ligne est désignée par son numéro, que je vérifie avant avec un `SELECT`. Rien n'est définitif avant `COMMIT` : si le contrôle montre une erreur, `ROLLBACK` annule toute la transaction.

**En préproduction**, les données sont seulement des exemples. Je supprime donc toutes les tables, puis je relance les étapes 4 et 5 de l'installation.

J'ai suivi cette procédure le 26 décembre 2026 : les textes et les allergènes de plusieurs menus ont été mis à jour, sans toucher aux 5 comptes de production.

### Consulter les journaux

En production, Symfony écrit ses erreurs dans le dossier `var/log/` de chaque site, en dehors de `public/` : ils ne sont pas accessibles depuis le navigateur. Il crée un fichier par jour (`prod-AAAA-MM-JJ.log`, au format JSON) et garde les 30 derniers (réglage de `config/packages/monolog.yaml`).

```bash
cd ~/vite_gourmand/prod
ls var/log/
tail -n 20 var/log/prod-$(date +%F).log
```

Le dossier `var/log/` n'existe pas tant qu'aucune erreur n'a été enregistrée : Symfony le crée à la première écriture. Je l'ai vérifié le 5 décembre 2026 en préproduction, en appelant une commande qui n'existe pas (`php bin/console commande-qui-nexiste-pas`). Symfony a créé `var/log/prod-2026-12-05.log`, avec l'erreur au niveau `CRITICAL`, puis j'ai supprimé ce fichier de test. Le site peut lui aussi écrire dans ce dossier : il tourne sous le même utilisateur que mon accès SSH (`devnicolas`), seul autorisé à lire le dossier `var/`, où il lit déjà son cache.

Les erreurs qui surviennent avant le démarrage de Symfony (par exemple une erreur de configuration de PHP) ne sont pas dans ce journal : l'interface d'alwaysdata en affiche un extrait dans la page **Logs** du site.

## CI/CD

### Cycle d'une modification

1. Je crée une branche depuis `dev` et j'ouvre une pull request vers `dev` : la **CI** vérifie le code proposé.
2. Je fusionne la pull request : le **déploiement** met à jour la préproduction.
3. Je vérifie la préproduction.
4. Pour une mise en production, j'ouvre une pull request de `dev` vers `main` : la CI vérifie à nouveau. Je la fusionne : le déploiement met à jour la production, puis une **release** est créée.

L'automatisation vérifie et déploie, mais elle ne crée ni ne fusionne aucune pull request : c'est moi qui décide de chaque étape.

La CI et le déploiement sont dans deux fichiers séparés, car ils interviennent à deux moments différents : la CI vérifie le code **proposé** (dans une pull request), le déploiement met en ligne le code **accepté** (après la fusion). Seul le déploiement a accès à la clé du serveur : une pull request, même ouverte par quelqu'un d'autre, ne peut rien faire sur le serveur.

### Vérification des pull requests (`.github/workflows/ci.yml`)

Déclenchée à chaque pull request vers `dev` ou `main`, sur une machine Ubuntu fournie par GitHub :

| Étape | Rôle |
|---|---|
| `actions/checkout` | Récupérer le code de la pull request |
| `shivammathur/setup-php` | Installer PHP 8.4 avec les mêmes extensions qu'en local (`pdo_mysql`, `mongodb` 2.5.9, `intl`, `zip`) et Composer |
| `composer validate --strict --no-check-publish` | Vérifier `composer.json` (l'option `--no-check-publish` ignore les champs utiles seulement pour publier une bibliothèque) |
| `composer install` | Installer les dépendances, outils de développement compris |
| `lint:yaml config --parse-tags` | Vérifier la syntaxe des fichiers de configuration |
| `lint:twig templates` | Vérifier la syntaxe des templates Twig |
| `lint:container` | Vérifier que la configuration des services est cohérente |
| `sass:build` | Vérifier que le SCSS compile |

Si une étape échoue, la vérification est rouge et la pull request vers `main` ne peut pas être fusionnée (voir « Protection de `main` »).

La CI ne lance pas encore de tests automatisés : le projet ne contient aucun test, et PHPUnit est réglé pour échouer quand il n'en trouve pas (`failOnWarning="true"`). L'étape `php bin/phpunit` sera ajoutée avec le premier test.

### Déploiement (`.github/workflows/deploiement.yml`)

Déclenché à chaque `push` sur `dev` ou `main`, c'est-à-dire à chaque fusion d'une pull request.

- **Choix du site** : `DOSSIER: ${{ github.ref_name == 'main' && 'prod' || 'preprod' }}`. Une fusion dans `main` déploie la production, une fusion dans `dev` la préproduction.
- **Un déploiement à la fois** : `concurrency` avec `cancel-in-progress: false`. Deux fusions rapprochées sur la même branche attendent leur tour ; un déploiement en cours n'est jamais interrompu au milieu.
- **Étape 1, préparer la connexion SSH** : la clé privée et l'empreinte du serveur sont lues dans les secrets de GitHub et passées par `env:`, jamais écrites directement dans les commandes. Elles sont enregistrées dans `~/.ssh/` après `umask 077`.
- **Étape 2, déployer** : la pipeline se connecte au serveur et lui envoie un script, que **le serveur exécute lui-même** :

```bash
set -euo pipefail
cd ~/vite_gourmand/"$1"
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction --no-progress
php bin/console sass:build
php bin/console asset-map:compile
php bin/console cache:clear
```

- `set -euo pipefail` arrête le script à la première erreur : la pipeline devient rouge au lieu de continuer sur un site à moitié mis à jour ;
- `git pull --ff-only` refuse de mélanger les modifications si le dossier du serveur a été modifié à la main : il échoue au lieu de créer une fusion sur le serveur ;
- les commandes suivantes sont celles de l'installation (étape 3), puis le cache est vidé pour prendre en compte le nouveau code.

Durée constatée : 35 secondes pour la préproduction, un peu plus d'une minute pour la production.

**Pourquoi le serveur construit lui-même le site** : c'est la solution la plus simple à écrire et à expliquer, et elle reprend exactement les commandes de l'installation manuelle. L'autre solution, construire le site sur la machine de GitHub puis copier le résultat sur le serveur (`rsync`), éviterait d'installer Composer et Dart Sass sur le serveur ; c'est une évolution possible.

### Secrets

| Secret GitHub | Contenu |
|---|---|
| `SSH_CLE_DEPLOIEMENT` | Clé SSH privée, dédiée au déploiement |
| `SSH_KNOWN_HOSTS` | Empreinte du serveur SSH d'alwaysdata |

La clé (`ed25519`) a été créée uniquement pour la pipeline. Elle n'a pas de phrase de passe, puisque personne ne peut la taper pendant le déploiement : c'est pour cela qu'elle ne sert à rien d'autre. Sa partie publique a été ajoutée au serveur avec `ssh-copy-id`. Si elle était exposée, il suffirait de retirer sa ligne du fichier `~/.ssh/authorized_keys` du serveur, sans changer le mot de passe du compte. Elle a été remplacée le 21 décembre 2026 (voir « Incident de sécurité du 15 décembre 2026 »).

L'empreinte du serveur permet à la pipeline de vérifier qu'elle parle bien au serveur d'alwaysdata, et non à un imposteur. Je ne l'ai pas désactivée : j'ai vérifié que l'empreinte lue par `ssh-keyscan` était identique à celle enregistrée sur mon poste (`SHA256:TvrGYSwNIKR1WW/1hYH7967mIz5FP1K51XW8OgNO6JU`).

### Protection de `main`

La branche `main` est protégée par une règle du dépôt (ruleset) : pas de suppression, pas de réécriture de l'historique, passage obligatoire par une pull request, et **la vérification `verifications` de la CI doit être verte** avant la fusion. Le code de la production a donc toujours été vérifié.

Les pull requests sont fusionnées par un commit de fusion (merge commit), le seul mode autorisé dans le dépôt : une fusion « squash » ou « rebase » de `dev` dans `main` créerait des commits différents dans les deux branches, qui ne se suivraient plus.

### Release à chaque mise en production

Après le déploiement de la production, le job `release` crée une release GitHub :

- il ne s'exécute que sur `main` (`if`) et seulement si le déploiement a réussi (`needs: deployer`) ;
- c'est le seul job qui a le droit d'écrire dans le dépôt (`permissions: contents: write`) ;
- il récupère tout l'historique (`fetch-depth: 0`) pour connaître les étiquettes existantes, prend la plus récente (`v0.*`, triée comme des numéros de version : `v0.10` vient après `v0.9`) et crée la suivante ;
- `gh release create … --generate-notes` rédige la release à partir des pull requests fusionnées depuis la précédente.

La première mise en production, le 29 novembre 2026, a créé la release **v0.1** (socle du projet, jalons J0 à J3).

La deuxième, le 26 décembre 2026, a créé la release **v0.2** : les pages publiques du site et les correctifs de sécurité de Symfony et de Twig. Après le déploiement, `composer audit`, lancé sur le serveur de production, n'a signalé aucune faille connue.

![Exécution du fichier deploiement.yml déclenchée par la fusion dans main (commit ec97b3f) : le job deployer réussit en 1 min 15 s, puis le job release, qui en dépend, réussit en 6 s ; statut Success, durée totale 1 min 26 s.](images/deploiement/pipeline-deploiement.png)

### Évolutions possibles

- ajouter les tests automatisés (PHPUnit) à la CI, avec une base MariaDB de test pour les tests fonctionnels ;
- tester automatiquement le site après chaque déploiement (par exemple avec `curl`, en donnant à la pipeline les identifiants de la préproduction dans un secret) ;
- demander une approbation manuelle avant le déploiement de la production (environnements GitHub) ;
- construire le site sur GitHub et copier le résultat sur le serveur (`rsync`).

## Incident de sécurité du 15 décembre 2026

### Ce qui s'est passé

alwaysdata a subi une intrusion du 15 décembre 2026 à 6 h 55 au 16 décembre vers 13 h 30 ([bulletin de sécurité d'alwaysdata](https://help.alwaysdata.com/fr/blog/2026-12-18-security-bulletin-december-15-intrusion/)). L'attaquant a eu accès à l'infrastructure et a cherché les secrets écrits en clair : mots de passe dans les fichiers de configuration, identifiants de bases de données, clés SSH.

Pour ce projet, les secrets les plus exposés sont ceux des fichiers `.env.local` des deux sites. J'ai donc considéré que **tous les secrets du compte `devnicolas` étaient compromis**, et je les ai tous renouvelés le 21 décembre 2026.

Deux éléments n'étaient pas exposés :

- les mots de passe gérés par alwaysdata lui-même, stockés sous forme d'empreintes ;
- la clé privée de déploiement : elle n'a jamais été sur le serveur, qui ne garde que la clé publique. Je l'ai quand même remplacée, comme le recommande alwaysdata.

Le site ne contient que des données de démonstration : aucune personne réelle n'est concernée. Pour un vrai client, il faudrait évaluer s'il faut prévenir la CNIL (dans les 72 heures, article 33 du RGPD) et les personnes dont les données étaient accessibles.

### Secrets renouvelés

J'ai d'abord sécurisé l'accès au compte, puis les secrets de l'application. Pour chaque mot de passe utilisé par un site, je prépare la modification de `.env.local` dans l'éditeur, je change le mot de passe chez le fournisseur, puis j'enregistre aussitôt : le site n'est coupé que quelques secondes.

| Secret | Où il est changé | Où il est utilisé | Vérification |
|---|---|---|---|
| Connexion à l'interface alwaysdata | — | — | Je me connecte avec mon compte Google, protégé par la validation en deux étapes (la double authentification d'alwaysdata ne fonctionne pas avec la connexion Google) |
| Mot de passe SSH `devnicolas` | **Accès distant > SSH** | Mon accès en ligne de commande | Connexion SSH ; `~/.ssh/authorized_keys` ne contient aucune clé inconnue |
| Clé de déploiement | Nouvelle clé `ed25519` (`ssh-keygen`, `ssh-copy-id`) | Secret GitHub `SSH_CLE_DEPLOIEMENT` | Ancienne clé retirée du serveur **avant** de relancer le déploiement de la préproduction : sa réussite prouve que la nouvelle clé est utilisée |
| Utilisateurs MariaDB `devnicolas_preprod`, `devnicolas_prod` et `devnicolas` | **Bases de données > MySQL > Utilisateurs** | `DATABASE_URL` des deux sites (`devnicolas` sert seulement à l'administration) | Page d'accueil avec les horaires lus en base ; `SELECT VERSION();` pour `devnicolas` |
| Utilisateurs Atlas `vg_preprod` et `vg_prod` | Atlas, **Database Access > Edit Password** | `MONGODB_URL` des deux sites | `php bin/console app:nosql:resynchroniser` sur chaque site |
| Adresse `devnicolas@alwaysdata.net` | **Emails > Adresses** | `MAILER_DSN` des deux sites et `.env` de mon portfolio | `mailer:test` reçu depuis chaque site ; formulaire de contact du portfolio |
| `APP_SECRET` | Nouvelle clé par site (`php -r 'echo bin2hex(random_bytes(16)), PHP_EOL;'`) | `.env.local` de chaque site | Les deux sites s'affichent ; les deux valeurs sont différentes (comptées sans être affichées) |
| Accès à la préproduction | `htpasswd -B`, sans `-c` | `~/protection/vg-preprod.htpasswd` | Nouveau mot de passe accepté dans une fenêtre de navigation privée |
| Comptes de production du site (5 comptes) | `security:hash-password`, puis `UPDATE` dans la session MariaDB | Table `utilisateur` de la production | 5 empreintes bcrypt complètes et toutes différentes |

Les nouveaux mots de passe des bases font toujours 32 caractères (lettres et chiffres seulement, voir « Bases de données »). Les deux `.env.local` restent en droits `600`. La connexion avec les nouveaux mots de passe des comptes de production sera testée quand la page de connexion sera en ligne.

### Vérifications d'intégrité

J'ai vérifié que rien n'avait été modifié pendant l'intrusion :

- **fichiers des sites** : `git status --short` n'affiche rien sur les deux sites, et le commit du serveur est le même que sur GitHub (`dev` pour la préproduction, `main` pour la production) ;
- **fichiers ignorés par Git** (`vendor/`, `var/`, `public/assets/`, `.env.local`) : `git status` ne les surveille pas. J'ai donc cherché tous les fichiers du compte modifiés pendant l'intrusion, avec une heure de marge de chaque côté, car je ne connais pas le fuseau horaire du serveur. Seuls les journaux d'alwaysdata ont été modifiés :

```bash
find ~ -type f -newermt "2026-12-15 05:55" ! -newermt "2026-12-16 14:30" ! -path "*/admin/logs/*"
```

- **bases de données** : aucune page du site n'écrit encore en base. Chaque table des deux bases MariaDB contient donc exactement le nombre de lignes de `sql/02-insertion.sql`, et la production contient bien ses 5 comptes. Dans MongoDB, chaque base contient ses 8 commandes.

Ces vérifications ont deux limites : la date d'un fichier peut être falsifiée, et compter les lignes ne détecte pas une valeur modifiée dans une ligne existante.

### Procédure à réutiliser

Si un secret fuit à nouveau, je suis le même ordre :

1. sécuriser l'accès au compte : connexion à l'interface, mot de passe SSH, clés autorisées dans `authorized_keys` ;
2. remplacer la clé de déploiement, et retirer l'ancienne **avant** de tester la nouvelle ;
3. pour chaque secret d'un site : générer le nouveau, préparer `.env.local`, changer le secret chez le fournisseur, enregistrer, vérifier le site ;
4. vérifier les fichiers et les bases sur la période de la fuite ;
5. noter l'incident dans ce document, sans aucun secret.
