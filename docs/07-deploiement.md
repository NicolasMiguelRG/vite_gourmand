# Déploiement

## Démarche

Le projet fonctionne dans trois environnements, avec les mêmes versions partout :

| Environnement | Où | Branche | Rôle |
|---|---|---|---|
| Local | Mon poste, conteneurs Docker (voir [04-environnement.md](04-environnement.md)) | Branche de travail issue de `dev` | Développer et tester chaque fonctionnalité |
| Préproduction | alwaysdata | `dev` | Vérifier en conditions réelles ce qui a été fusionné, avant la production |
| Production | alwaysdata | `main` | Le site utilisé par les clients |

Le choix d'alwaysdata est justifié dans [03-choix-techniques.md](03-choix-techniques.md). Cette partie décrit comment l'hébergement est configuré. Aucun mot de passe n'y figure : ils sont rangés dans mon gestionnaire de mots de passe et, sur le serveur, ils seront écrits dans le fichier `.env.local` de chaque site, au moment du déploiement.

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

Les mots de passe font 32 caractères aléatoires, uniquement des lettres et des chiffres. Ils seront écrits dans l'adresse de connexion `DATABASE_URL`, où des caractères comme `@`, `:`, `/` ou `#` ont un sens et casseraient la connexion.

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

La production n'est pas protégée : c'est le site destiné aux clients, et le lien demandé pour l'évaluation.

### Accès SSH

L'accès SSH au compte fonctionne :

```bash
ssh devnicolas@ssh-devnicolas.alwaysdata.net
```

Il a servi à compiler l'extension `mongodb` et à vérifier les bases et les sites. Le déploiement continu l'utilisera avec une clé SSH dédiée, rangée dans les secrets de GitHub. Le serveur SSH interdit de laisser des programmes tourner en arrière-plan : pour des tâches régulières, alwaysdata propose ses tâches planifiées.

## Services externes

### MongoDB Atlas

La base non relationnelle de la préproduction et de la production est un **cluster gratuit** de MongoDB Atlas, nommé `vite-gourmand`. Il est hébergé chez AWS, dans la région **Paris (eu-west-3)** : les données restent en France. Il fonctionne en **MongoDB 8.0.39**, la même version majeure que le conteneur local (`mongo:8.0`). Atlas ne permet qu'un cluster gratuit par projet : la préproduction et la production partagent donc ce cluster, chacune avec sa propre base et son propre utilisateur, comme sur alwaysdata.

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

**Limites assumées.** L'adresse `devnicolas@alwaysdata.net` est partagée avec mon portfolio, et le domaine `alwaysdata.net` avec les autres clients d'alwaysdata. Pour un vrai client, j'utiliserais une adresse sur son propre nom de domaine (par exemple `contact@vite-et-gourmand.fr`), authentifiée par SPF et DKIM. Aucune limite d'envoi n'est indiquée dans la documentation d'alwaysdata : à vérifier auprès du support si le volume augmente.

### Nom de domaine

Je n'ai pas acheté de nom de domaine pour ce projet de formation : le site utilise l'adresse fournie par alwaysdata (voir « Sites »).

Ce choix a changé le service d'envoi des mails. J'avais prévu **Brevo**, mais Brevo ne peut authentifier qu'un domaine que l'on possède. Sans domaine, il remplace l'adresse d'expédition par une adresse en `@brevosend.com`, et les mails risquent d'être classés en indésirables. Le SMTP d'alwaysdata, lui, envoie des mails authentifiés depuis `alwaysdata.net`, sans domaine ni compte supplémentaire. Avec un nom de domaine, Brevo redeviendrait un bon choix (300 mails par jour gratuits, statistiques d'envoi).

## Étapes

## CI/CD