# Gestion de projet

## Méthode

Le projet est mené seul, avec un temps disponible irrégulier.
Des sprints de durée fixe n'étaient donc pas adaptés.
J'utilise un modèle hybride, le **Scrumban** :

- **de Scrum** : un backlog priorisé, des jalons et une rétrospective à la fin de chaque jalon ;
- **de Kanban** : un flux tiré (je prends la carte suivante en haut du Backlog quand j'ai du temps) et une limite de travail en cours.

## Outil : GitHub Projects

Tableau de suivi : [Vite & Gourmand - ECF](https://github.com/users/NicolasMiguelRG/projects/2/views/1)

J'ai choisi GitHub Projects car les cartes sont des issues du dépôt : chaque carte est reliée à sa branche, à ses commits et à sa pull request, ce qui assure la traçabilité du travail.

| Colonne  | Rôle                                           |
| -------- | ---------------------------------------------- |
| Backlog  | Toutes les cartes à faire, triées par priorité |
| En cours | Cartes en cours de construction (2 maximum)    |
| En test  | Cartes construites, en cours de vérification   |
| Terminé  | Cartes testées et fusionnées dans `dev`        |

Champs personnalisés :

- **Priorité** : P0 (priorité absolue), P1 (important), P2 (bonus)
- **Jalon** : J0 à J5
- **Catégorie** : Conception, Fonctionnalité, Documentation, DevOps, Bug
- **Taille** : S (moins de 2h), M (une demi-journée), L (une journée ou plus, à découper si possible)

Automatisations :

- une issue ajoutée au projet arrive dans le Backlog ;
- l'ouverture d'une pull request liée à une issue (mot-clé « Closes #X ») fait passer la carte en En test ;
- la fusion de la pull request dans `dev` ferme l'issue et fait passer la carte en Terminé ;
- une carte déplacée manuellement en Terminé ferme automatiquement son issue.

![Historique complet de l'issue #4](images/gestion-projet/gestion-projet-cycle-complet-issue-4.png)

_Historique de l'issue #4 : passage automatique en En test à l'ouverture de la pull request #7, puis fermeture et passage en Terminé à sa fusion._

### User stories : les cartes font référence

Les fonctionnalités du jalon J4 sont décrites sous forme de user stories, une carte par story.
Chaque carte contient la user story, ses critères d'acceptation, ses dépendances (« Dépend de : #X ») et les règles de gestion concernées.

**Les cartes sont la source de vérité** : c'est la carte qui fait foi, et non une copie dans la documentation.
Une même information écrite à deux endroits finit toujours par diverger ; en la gardant sur la carte, elle reste reliée à la branche, aux commits et à la pull request qui la réalisent.
La documentation n'en contient qu'un tableau récapitulatif, dans le [cahier des charges](02-cahier-des-charges.md#user-stories).

Pour que toutes les cartes aient la même structure, j'utilise un modèle de carte (`.github/ISSUE_TEMPLATE/user-story.md`) :

- le titre commence par « US · », pour distinguer les user stories des autres cartes (tâches techniques, documentation) ;
- les critères communs à toutes les user stories (affichage sur ordinateur et mobile, accessibilité, contrôles côté serveur, tests, documentation) y sont écrits une seule fois.

Une vue « Table » du tableau, filtrée sur le jalon J4, affiche toutes les user stories avec leur statut, leur priorité et leur taille.

## Jalons

| Jalon                     | Contenu                                                     | Date cible  | Date réelle |
| ------------------------- | ----------------------------------------------------------- | ----------- | ----------- |
| J0 - Mise en place        | Dépôt, branches, tableau, documentation                     | 8 novembre  | 31 octobre  |
| J1 - Analyse & conception | Cahier des charges, UML, MCD, choix techniques              | 15 novembre | 14 novembre |
| J2 - Maquettes & charte   | Wireframes, mockups, palette, police                        | 22 novembre | 22 novembre |
| J3 - Socle technique      | Environnement, bases de données, CI/CD, premier déploiement | 29 novembre | 5 décembre |
| J4 - Fonctionnalités      | Développement par fonctionnalité complète                   | 27 décembre |             |
| J5 - Finalisation         | RGAA, sécurité, tests, manuel, charte PDF, copie            | 1er janvier |             |

## Règle de passage d'un jalon à l'autre

Je considère un jalon terminé quand toutes ses cartes P0 sont terminées.
Les cartes P1 et P2 restantes sont reportées dans le Backlog.
À l'exception du cas où une carte du jalon suivant dépend de l'une d'elles : dans ce cas, je la traite en priorité.
Ces dépendances sont notées dans la description des cartes sous la forme « Dépend de : #X ».

## Definition of Done

Une carte passe en Terminé lorsque :

- le code est testé ;
- la pull request est fusionnée dans `dev` ;
- les règles d'accessibilité de base sont respectées ;
- la documentation est mise à jour si nécessaire ;
- toute recherche sur un site anglophone ayant servi est notée dans `recherches-anglophones.md`.

## Workflow Git

- `dev` : branche par défaut du dépôt, branche d'intégration du code en cours de construction et à tester
- `main` : code stable, prêt au déploiement, protégé (aucun envoi direct, fusion uniquement par pull request)
- une branche par fonctionnalité, créée depuis `dev`, puis fusionnée dans `dev` après test
- `dev` est fusionnée dans `main` une fois testée
- chaque fusion de `dev` vers `main` donne lieu à une release GitHub versionnée (v0.1, v0.2...), qui liste les pull requests incluses et constitue l'historique des mises en production

`dev` est la branche par défaut car c'est sur elle qu'arrive tout le travail :
les mots-clés de liaison (« Closes #X ») ne fonctionnent que pour une pull request
qui cible la branche par défaut.

![Protection de la branche main](images/gestion-projet/gestion-projet-protection-main.png)

_Tentative de modification directe de `main` : GitHub impose de passer par une nouvelle branche et une pull request._

Convention de nommage des branches :

- `feature/...` : fonctionnalité
- `docs/...` : documentation
- `fix/...` : correction de bug

## Rétrospectives

### J0 – Mise en place (cible : 8 novembre · réel : 31 octobre)

**Ce qui a fonctionné**

Tout le jalon s'est déroulé comme prévu et a été terminé une semaine avant la date cible.
L'organisation du projet a été préparée avec l'aide de Claude (IA), complétée par la lecture
de la documentation de GitHub Projects.

**Difficultés**

J'avais configuré l'automatisation de mes cartes à partir des pull requests, avec `main` comme
branche par défaut. Or mes fonctionnalités sont créées à partir de `dev`, et leurs pull requests
sont fusionnées dans `dev`. Le mot-clé « Closes #X » ne fonctionnant que pour les pull requests
qui ciblent la branche par défaut, l'automatisation n'aurait jamais fonctionné.

**Ajustements**

- J'ai fait de `dev` la branche par défaut, et modifié la règle de protection pour qu'elle cible
  `main` par son nom.
- J'ai décidé de tracer les mises en production par des releases GitHub (v0.x) à chaque fusion
  de `dev` vers `main`. Je déciderai au J3 si leur création est automatisée.

**Pour la suite**

Je conserve la même méthode pour les prochains jalons.

### J1 – Analyse & conception (cible : 15 novembre · réel : 14 novembre)

**Ce qui a fonctionné**

Le jalon s'est bien déroulé et a été terminé un jour avant la date cible.
Cette avance s'explique en partie par un temps disponible plus important que prévu
pendant ces deux semaines, et pas seulement par une meilleure vitesse de travail.

**Difficultés**

Chaque étape de la conception a fait apparaître des oublis ou des incohérences dans les
documents déjà terminés (cahier des charges, diagrammes de cas d'utilisation…). Chaque
modification entraînait donc des corrections en cascade sur plusieurs documents.
La rédaction de la documentation a aussi été la partie la plus difficile pour moi :
c'est mon point faible, et ce jalon en demandait beaucoup.

**Ajustements**

- J'ai réalisé le modèle conceptuel de données (#14) avant le diagramme de séquence (#13),
  car le diagramme de séquence montre les échanges avec la base de données : il fallait
  d'abord savoir quelles données elle contient.
- J'ai passé la carte « Mettre en place le CI/CD avec GitHub Actions » (#6) de P1 à P0,
  car la documentation du déploiement (#73), en P0, dépend d'elle.

**Cartes ajoutées pendant le jalon**

| Carte                                                                                | Jalon   | Justification                                                                                                                                                                                                        |
| ------------------------------------------------------------------------------------ | ------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| #20 Mettre à jour la documentation de conception après les user stories              | J1 · P0 | Les user stories ont fait apparaître des règles et des cas absents du cahier des charges et des diagrammes. Il fallait les mettre à jour avant le MCD, pour le construire à partir d'une source d'informations sûre. |
| #17 Documenter la structure du dépôt                                                 | J3 · P2 | Les images de la documentation ont été réorganisées en un sous-dossier par fichier pendant la #11 : cette convention doit être documentée.                                                                           |
| #22 à #24 Tâches techniques (gabarit commun, journalisation des erreurs, base NoSQL) | J3 · P0 | Nécessaires à plusieurs user stories, mais ce ne sont pas des fonctionnalités visibles par l'utilisateur.                                                                                                            |
| #25 à #65 User stories                                                               | J4      | Résultat prévu de la #12 : une carte par user story.                                                                                                                                                                 |
| #68 Imprimer le bon de livraison d'une commande                                      | J4 · P2 | Idée apparue pendant le MCD, pour que le livreur dispose des coordonnées du client.                                                                                                                                  |
| #72 et #73 Documentation de l'environnement et du déploiement                        | J3 · P0 | Documents exigés par l'énoncé, qui n'étaient pas encore prévus dans le Backlog.                                                                                                                                      |
| #74 Rédiger la rétrospective du J1                                                   | J1 · P1 | Bilan du jalon, comme la #8 pour le J0.                                                                                                                                                                              |

**Pour la suite**

Je maintiens les dates cibles des jalons suivants. L'avance du J1 venant en partie d'un temps
disponible plus important que prévu, je ne compte pas sur elle pour la suite. Si besoin, le J2
(maquettes et charte) et le J3 (socle technique) peuvent avancer en parallèle, car les maquettes
ne bloquent pas l'installation technique. Je vérifierai le rythme réel à la rétrospective du J2
et j'ajusterai le planning si nécessaire.

### J2 – Maquettes & charte (cible : 22 novembre · réel : 22 novembre)

**Ce qui a fonctionné**

Le jalon a été livré à la date cible. L'enchaînement des cartes défini lors de sa
préparation a été respecté : la charte graphique et les wireframes, indépendants l'un
de l'autre, ont été réalisés en premier ; les mockups, qui s'appuient sur les deux, ont
suivi (mobiles avant bureau, selon l'approche _mobile first_) ; la charte rédigée et
exportée en PDF a clôturé le jalon.

**Difficultés**

La conception graphique n'est pas mon domaine de prédilection : ce jalon m'a demandé
plus d'efforts et de temps que les autres. Le travail était long (charte, wireframes et
mockups pour trois écrans en version mobile et bureau), alors que mon temps disponible
était réduit : il s'est concentré sur deux week-ends (14-15 novembre et 22 novembre).
La version gratuite de Figma limite aussi un fichier à trois pages. J'ai donc regroupé
la charte, les wireframes et les mockups dans un seul fichier, une page pour chacun,
et séparé leurs différentes parties par des sections.

**Ajustements**

- J'ai ajouté un composant « Encadré/Information » à la planche de la charte, car les
  mockups utilisaient un encadré vert sauge pour les informations (réduction, livraison)
  qui n'existait pas encore parmi les composants.
- J'ai fixé une convention de nommage des images (minuscules, tirets, sans accent), car
  les noms automatiques de Figma (espaces, accents, majuscules) gênent les liens de la
  documentation. Les images des cartes précédentes ont été renommées.

**Cartes ajoutées pendant le jalon**

| Carte                              | Jalon   | Justification                            |
| ---------------------------------- | ------- | ---------------------------------------- |
| #86 Rédiger la rétrospective du J2 | J2 · P1 | Bilan du jalon, comme la #74 pour le J1. |

**Pour la suite**

Le J2 a confirmé que mon temps disponible reste limité : quelques après-midi et les
week-ends, soit deux week-ends pour les cinq cartes de ce jalon. En revanche, je serai en
congés du 21 décembre au 3 janvier, date limite du rendu. Avec les dates actuelles, cette
période tomberait entièrement dans le J5, alors que le J4 (42 user stories) est le jalon
le plus chargé. J'ajuste donc le planning :

- le J4 passe du 20 au 27 décembre, pour lui consacrer ma première semaine de congés ;
- le J5 passe du 31 décembre au 1er janvier, ce qui garde deux jours de marge avant le rendu ;
- le J3 reste au 29 novembre : je le réévaluerai à sa rétrospective.

Si le temps manque au J4, les cartes P1 et P2 seront reportées en premier, conformément
à la règle de passage d'un jalon à l'autre.

### J3 – Socle technique (cible : 29 novembre · réel : 5 décembre)

**Ce qui a fonctionné**

Onze des quatorze cartes du jalon étaient terminées le 29 novembre, jour de la date
cible : l'environnement, les bases de données, l'hébergement, le CI/CD et la première
mise en production (release v0.1) étaient en place. Ce résultat vient surtout du temps
que j'y ai consacré : j'ai travaillé sur le projet du matin au soir, notamment le
week-end des 28 et 29 novembre, en laissant de côté d'autres tâches personnelles.

Le déplacement de l'environnement de développement dans WSL (#95), au début du jalon,
a aussi fait gagner du temps sur toutes les cartes suivantes : l'affichage d'une page
est passé de 3,4 secondes à 0,1 seconde, et les commandes comme les réponses du serveur
sont devenues nettement plus rapides.

**Difficultés**

Je voulais au départ installer PHP directement sous Windows, l'environnement que je
connais le mieux. Mais PHP 8.4, la version utilisée par l'hébergeur, y était bloqué par
le Contrôle intelligent des applications. Plutôt que de désactiver cette protection,
j'ai fait tourner PHP dans un conteneur Docker (#88), ce qui m'a obligé à apprendre un
environnement moins familier, mais identique à celui de la production. Avec le recul,
une fois le projet passé dans WSL, j'aurais pu installer PHP directement sous Linux sans
conteneur. Je garde pourtant Docker : les versions sont fixées dans un fichier versionné,
tout l'environnement démarre en une seule commande et il se reproduit à l'identique sur
un autre poste.

Les trois cartes de documentation du jalon (#73, #93 et #17) ont glissé d'une semaine :
elles ont été terminées le 5 décembre au lieu du 29 novembre. En semaine, j'ai consacré
mon temps à un autre projet personnel, et la rédaction reste le travail qui me demande
le plus d'efforts.

**Ajustements**

- J'ai affiné tout le Backlog du J4 le 23 novembre, car les user stories avaient été
  écrites le 8 novembre, avant le MCD, le diagramme de séquence, les choix techniques et
  les maquettes. Je les ai toutes relues pour y reporter ces décisions (dépendances,
  base NoSQL, maquettes) et fixer l'ordre de codage, sans changer le périmètre.
- J'ai décidé de ne pas acheter de nom de domaine (#91), car l'énoncé ne l'exige pas :
  le site est publié sur l'adresse fournie par alwaysdata, avec un chemin pour la
  préproduction et un autre pour la production.
- J'ai remplacé Brevo par le serveur SMTP d'alwaysdata pour l'envoi des mails (#92), car
  sans nom de domaine, Brevo remplace l'adresse d'expédition par une des siennes, ce qui
  augmente le risque que les mails arrivent dans les indésirables. Le SMTP d'alwaysdata
  est inclus dans l'hébergement : c'est un service externe et un compte en moins.

**Cartes ajoutées pendant le jalon**

| Carte                                                         | Jalon   | Justification                                                                                                      |
| ------------------------------------------------------------- | ------- | ------------------------------------------------------------------------------------------------------------------ |
| #88 à #93 Environnement, base de données, hébergement, README | J3 · P0 | Créées au début du jalon pour compléter le socle technique ; #89 / #90 et #91 / #92 découpées pour rester de taille raisonnable. |
| #95 Déplacer l'environnement de développement dans WSL        | J3 · P0 | Lenteur des fichiers partagés entre Windows et les conteneurs Docker, découverte pendant la #88.                     |
| #112 Rédiger la rétrospective du J3                           | J3 · P1 | Bilan du jalon, comme la #74 pour le J1 et la #86 pour le J2.                                                       |

**Pour la suite**

Le J3 s'est terminé le 5 décembre, une semaine après sa date cible : les cartes de
code ont été tenues grâce à des journées entières consacrées au projet, mais les
cartes de documentation ont glissé, car en semaine mon temps va à un autre projet.
Le J4 commence donc avec une semaine de retard, pour la partie la plus chargée du
projet (42 user stories, estimées entre 80 et 110 heures).

Je garde pourtant les dates cibles fixées à la rétrospective du J2 :

- le J4 reste au 27 décembre : ma première semaine de congés (21 au 27 décembre) me
  permettra de travailler sur le projet du matin au soir, en plus des week-ends d'ici là ;
- le J5 reste au 1er janvier, ce qui garde deux jours de marge avant le rendu du 3 janvier.

Si le temps manque au J4, les cartes P1 et P2 (#31, #64, #65 et #68) seront reportées en
premier, conformément à la règle de passage d'un jalon à l'autre. Comme la documentation
a été mon point faible sur ce jalon, je prévoirai large pour la rédaction du J5.

## Sources

- [Planning and tracking with Projects](https://docs.github.com/en/issues/planning-and-tracking-with-projects)
- [Creating a project](https://docs.github.com/en/issues/planning-and-tracking-with-projects/creating-projects/creating-a-project)
- [Customizing the board layout](https://docs.github.com/en/issues/planning-and-tracking-with-projects/customizing-views-in-your-project/customizing-the-board-layout)
- [Using the built-in automations](https://docs.github.com/en/issues/planning-and-tracking-with-projects/automating-your-project/using-the-built-in-automations)
- [Managing visibility of your projects](https://docs.github.com/en/issues/planning-and-tracking-with-projects/managing-your-project/managing-visibility-of-your-projects)
- [Creating rulesets for a repository](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/creating-rulesets-for-a-repository)
