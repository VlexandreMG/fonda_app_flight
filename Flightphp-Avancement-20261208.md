# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown. Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `\[x\]`. L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
| - | - |
| Membre 1 (user git) | Tsiky Christelle MIALISOA |
| ETU 1 (numéro étudiant du membre 1) | ETU004225 |
| Membre 2 (user git) | Andriatsiory Alexandre RAKOTOMALALA  |
| ETU 2 (numéro étudiant du membre 2) | ETU004339 |
| Contexte choisi (gargote, papeterie, autre) | gargote |
| Nom du projet | Gargote  |
| Adresse du dépôt Git | [https://github.com/VlexandreMG/fonda\_app\_flight](https://github.com/VlexandreMG/fonda_app_flight) |


**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`


## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)

- [x] Les rôles et la protection des routes fonctionnent

- [ ] Les clients : liste, détail, création, modification et suppression avec confirmation

- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`

- [ ] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** pas de pages pour les clients (ils n'apparaissent que dans une liste déroulante) ; `README` vide ; `schema.sql` affiche l'erreur « table role already exists » (table `role` créée deux fois) ; la branche `main` est restée à l'état du 7 décembre, tout le travail est sur `dev`.


## Vue d'ensemble

| \# | Étape | Statut | Date de fin |
| - | - | - | - |
| 1 | Produits et catégories | En cours | … |
| 2 | Commandes et lignes de commande | En cours | … |
| 3 | Tri, recherche et filtres | En cours | … |
| 4 | Formulaires complets | En cours | … |
| 5 | Suppression logique et suppression définitive | À faire | … |
| 6 | Tableau de bord | En cours | … |
| 7 | Profil et paramètres | À faire | … |
| 8 | Navigation et retours à l'utilisateur | En cours | … |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |



## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| - | - | - | - |
| Tables `Category` et `Product` ajoutées au schéma | \[x\] | 8 déc. 2026 | ETU 1 (tables `categoriePlat` et `plat`) |
| Liste des produits avec leur catégorie | \[x\] | 11 déc. 2026 | ETU 2 |
| Détail d'un produit | \[x\] | 11 déc. 2026 | ETU 1 |
| Création et modification d'un produit (prix, stock, catégorie) | \[ \] | 8 et 11 déc. 2026 | Les deux (création : ETU 1, modification : ETU 2) ; pas de stock, et la page de création renvoie une erreur 404 depuis l'ajout de la route `/plat/@id` |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | \[x\] | 11 déc. 2026 | ETU 2 (lecture : admin et client ; écriture : admin) |


**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

`plat.idCategorie` est une clé étrangère obligatoire vers `categoriePlat`, et les clés étrangères sont activées (`PRAGMA foreign_keys = ON`) : on ne peut pas créer un plat dans une catégorie qui n'existe pas. Le prix est un `DECIMAL(10,2) NOT NULL`, mais aucune contrainte `CHECK (prix > 0)` n'empêche encore un prix nul ou négatif. Il n'y a pas de stock : dans une gargote, les plats sont préparés à la demande.


## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| - | - | - | - |
| Tables `Order` et `OrderLine` ajoutées au schéma | \[x\] | 8 déc. 2026 | ETU 1 (tables `commande` et `commandeDetail`) |
| Création d'une commande avec plusieurs lignes | \[x\] | 8 déc. 2026 | ETU 1 |
| Prix unitaire copié dans la ligne (`unit\_price`) | \[x\] | 8 déc. 2026 | ETU 1 (colonne `pu`) |
| Total de la commande recalculé à chaque modification des lignes | \[x\] | 11 déc. 2026 | ETU 1 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | \[ \] | … | … |
| Liste et détail d'une commande avec le client et les lignes | \[x\] | 11 déc. 2026 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | \[ \] | … | … |
| Annulation d'une commande par le gestionnaire | \[ \] | … | … |


**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total est la somme de quantité × prix unitaire pour chaque ligne. Il est calculé en PHP à la création et à la modification, puis enregistré dans `commande.prixTotal`, le tout dans une transaction. Le prix unitaire est copié dans `commandeDetail.pu` au moment de la commande : si le prix du plat change plus tard, les anciennes commandes gardent le prix réellement payé.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Connecté avec un compte serveur, ouverture de `/register` (réservé à l'admin) : « Accès refusé » (code 403). Le test « un utilisateur ouvre la commande d'un autre » n'est pas encore possible, car les commandes ne sont pas reliées à un compte utilisateur.


## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| - | - | - | - |
| Tri par colonne sur l'ensemble des données (côté serveur) | \[ \] | … | … |
| Recherche textuelle avec délai de déclenchement | \[ \] | … | … |
| Filtres (statut, date, catégorie) | \[x\] | 11 déc. 2026 | ETU 1 (date minimale, date maximale et client) |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | \[ \] | 11 déc. 2026 | ETU 1 (filtres dans l'adresse, mais perdus au changement de page) |
| Message clair quand aucun résultat ne correspond | \[ \] | … | … |


**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire de la liste envoie `dateMin`, `dateMax` et `idClient` en `GET` vers `/commande/filter`. `CommandeController::filterCommande` lit ces valeurs dans `Flight::request()->query` et vérifie que `idClient` est un entier. `Commande::getAllByPage` ajoute une condition `AND` par filtre rempli, avec des paramètres liés (`bindValue`) : la saisie ne peut pas modifier la requête.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** pas encore réalisé.


## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné *(création de compte uniquement)*

- [x] Saisie conservée après une erreur *(création de compte et création de commande)*

- [ ] Protection contre le double envoi (bouton désactivé ou jeton)

- [x] Validation côté serveur au moins aussi stricte que côté client *(sauf création et modification de plat, sans validation)*

- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
| - | - | - |
| Connexion | Jeton CSRF valide ; identifiant et mot de passe corrects ; 5 échecs en 15 minutes bloquent la connexion | « Identifiants incorrects. » ; « Trop de tentatives échouées. Réessayez dans 15 minutes. » ; « Le formulaire a expiré. Merci de réessayer. » |
| Création de compte (admin) | Identifiant de 3 à 30 caractères (lettres sans accent, chiffres, `_` ou `.`) et pas déjà pris ; mot de passe de 8 à 72 caractères ; confirmation identique ; rôle existant en base | « Ce nom d'utilisateur est déjà pris. » ; « Le mot de passe doit faire entre 8 et 72 caractères. » ; « Les deux mots de passe ne sont pas identiques. » ; « Choisissez un rôle dans la liste. » |
| Création de commande | Client et table : entiers supérieurs à zéro ; au moins une ligne avec un plat et une quantité d'au moins 1 | « Veuillez renseigner une date, un client et une table valides. » ; « Ajoutez au moins un plat avec une quantité supérieure à zéro. » |
| Modification de commande | Date au format AAAA-MM-JJ ; client et table existants ; lignes complètes et appartenant à la commande ; quantité d'au moins 1 | Page d'erreur 400 : « Données invalides pour la mise à jour de la commande. » ou « Les lignes de commande sont invalides. » |
| Table (création et modification) | Numéro entier supérieur à zéro | « Le numéro doit être un entier supérieur à zéro. » |
| Plat (création et modification) | Aucune règle côté serveur pour l'instant | Aucun |



## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted\_at` présent sur les entités concernées

- [ ] La suppression normale remplit `deleted\_at` au lieu d'effacer la ligne

- [ ] Les listes et les recherches ignorent les lignes supprimées

- [x] Suppression définitive réservée à l'administrateur

- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Pour l'instant, la suppression est définitive, réservée à l'admin, et en cascade écrite dans le code. Supprimer une commande efface d'abord ses lignes puis la commande, dans une transaction. Supprimer un plat efface toutes les commandes qui le contiennent, avec leurs autres lignes. Cette règle fait disparaître des ventes du tableau de bord : il faut passer à une suppression logique (`deleted_at`) pour les plats afin de garder l'historique des commandes.


## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| - | - | - | - |
| Commandes du jour | \[ \] | … | … |
| Chiffre d'affaires | \[ \] | … | … (vue SQL `ca\_mois` créée par ETU 1, pas encore affichée) |
| Commandes en attente | \[ \] | … | … |
| Choix de la période | \[ \] | … | … |
| Graphique d'évolution adapté à la donnée | \[x\] | 15 déc. 2026 | ETU 1 (plats les plus vendus) |
| Totaux identiques à ceux des listes | \[ \] | … | … |


**Type de graphique choisi et justification :** un camembert (Chart.js) des quantités vendues par plat : il montre la part de chaque plat dans les ventes. Pour suivre une évolution dans le temps, comme le chiffre d'affaires par mois, des barres ou une courbe seront plus adaptées.

**Requête SQL principale du tableau de bord (à coller) :**

```
CREATE VIEW IF NOT EXISTS PLAT_PLUS_VENDU AS
SELECT p.nom AS nomPlat, SUM(cd.quantite) AS quantiteTotale
FROM commande co
JOIN "commandeDetail" cd ON cd.idCommande = co.id
JOIN plat p ON p.id = cd.idPlat GROUP BY p.nom;

SELECT * FROM PLAT_PLUS_VENDU;
```


## Étape 7 : Profil et paramètres

- [ ] Modification du nom et de l'e-mail

- [ ] Changement de mot de passe avec saisie de l'ancien

- [ ] Aucun champ « rôle » accepté dans une requête de profil

- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** pas encore de page profil.


## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire

- [ ] Retour arrière et rafraîchissement sans perte de contexte

- [ ] Message de succès et d'erreur après chaque action

- [ ] Indicateur de chargement ou retour visuel après une action

- [x] État « liste vide » avec consigne *(plats, tables, détail d'une commande et tableau de bord ; manque pour la liste des commandes)*

- [ ] Aucune trace technique affichée à l'utilisateur

- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** pas encore testé.


## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)

- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)

- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)

- [ ] Affichage correct sur téléphone

- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Pas encore de test extérieur. Le style commun (bleu `#24317a` sur fond gris clair) n'est appliqué qu'à la connexion, à la création de compte et à l'accueil.


## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible

- [ ] `README` à jour (installation, lancement, comptes de démonstration)

- [ ] `schema.sql` et `seed.sql` à jour

- [ ] Maquettes et charte ajoutées au dépôt

- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter

- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger

- [ ] Créer une commande de deux lignes pour ce client

- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles

- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair

- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées

- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes

- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : [https://github.com/VlexandreMG/fonda\_app\_flight/commit/e233c3bcab064610f54f05bdbbc2d560721b8daf](https://github.com/VlexandreMG/fonda_app_flight/commit/e233c3bcab064610f54f05bdbbc2d560721b8daf) (branche `dev`)**


## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
| - | - | - | - | - |
| Mise en place | Claude (Claude Code) | Remettre le projet Flight à zéro, écrire le `.gitignore`, expliquer la création de la base SQLite (`docs/SQLITE.md`) | Base créée et ouverte depuis l'application | Activation du pilote `pdo_sqlite`, absent au départ |
| Prérequis : connexion et rôles | Claude (Claude Code) | Générer la connexion, la création de compte par l'admin et la protection des pages, en version allégée, puis la documenter (`docs/AUTH.md`) | Tests : mauvais mot de passe, jeton CSRF absent, blocage après 5 échecs, page admin ouverte avec un compte serveur (403) | ETU 2 a modifié le middleware pour accepter une liste de rôles |
| Droits | Claude (Claude Code) | Méthode pour concevoir les autorisations : acteurs, actions, matrice des droits (`docs/AUTORISATION.md`) | Matrice relue et choisie par le binôme | Choix du parcours : le client passe sa commande, le serveur la traite |
| 1 : liste et modification des plats | Claude (Claude Code) | Guidage pas à pas ; code écrit par ETU 2, puis relu par l'IA | Pages testées dans le navigateur | Corrections d'ETU 2 : `redirect` au lieu de `render` après l'envoi, attribut `selected` mal placé |
| 2, 3 et 6 : commandes et tableau de bord | GitHub Copilot | Aide au code des commandes et du tableau de bord (ETU 1) | … | … |


**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Dans le code de connexion généré, l'IA avait écrit `?>` dans un commentaire `//`. En PHP, ces deux caractères ferment le bloc de code même dans un commentaire : la suite du fichier s'affichait comme du texte. Nous l'avons repéré en ouvrant la page, puis avec `php -l`, et corrigé en retirant `?>` du commentaire.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Un middleware est un contrôle placé avant le contrôleur. Il regarde la session et le rôle : s'il manque quelque chose, il arrête la requête (renvoi vers `/login` ou « Accès refusé ») ; sinon, il laisse passer. On l'attache à un groupe de routes pour ne pas répéter ce contrôle dans chaque fonction.


## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
| - | - | - | - | - |
| 11 décembre 2026 | ≈ 4 h 15 | Liste et modification des plats ; liste, filtres, modification et suppression des commandes ; détail d'un plat | Gestion des clients, suppression des plats, README, maquettes | Vue introuvable, erreur de clé étrangère |
| 13 décembre 2026 | à préciser | Suppression d'un plat (avec ses commandes) | Confirmation avant suppression, suppression logique | … |
| 15 décembre 2026 | à préciser | Tableau de bord : graphique des plats les plus vendus, vues SQL, nouvelles données de démonstration | Chiffre d'affaires par mois à afficher, README | … |



## Répartition globale du travail

| Membre | Principales contributions |
| - | - |
| Membre 1 (ETU 1) | Modèle de données et données de démonstration ; création de plats et catégories ; gestion des tables ; commandes (création, liste, filtres, pagination, modification, suppression) ; détail d'un plat ; suppression des plats ; tableau de bord des plats les plus vendus (aidée par Copilot) |
| Membre 2 (ETU 2) | Mise en place du projet et de SQLite ; connexion et rôles (code généré avec l'aide de Claude) ; liste et modification des plats ; documentation (avec l'IA) |



## Bilan du binôme

**Points réussis :** commandes à plusieurs lignes avec prix unitaire copié et total recalculé dans une transaction ; filtres par date et par client ; pages protégées selon le rôle ; premier graphique sur le tableau de bord.

**Difficultés principales du projet :** garder le même nom de colonne entre les requêtes, les contrôleurs et les vues (le passage de `prix` à `prixPlat` a cassé d'autres pages) ; l'ordre des routes (`/plat/@id` attrape `/plat/create`) ; les données liées lors d'une suppression.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route peut contenir un paramètre (`/plat/@id`) qui arrive dans la fonction du contrôleur ; les filtres passent dans l'adresse (`GET`) alors que les formulaires d'action passent en `POST` ; une transaction garantit que la commande et ses lignes sont enregistrées ensemble ou pas du tout.

**Points à reprendre avec l'enseignant :** la suppression logique et son effet sur les totaux ; les statuts de commande ; le lien entre une commande et le compte du client ; la protection CSRF des formulaires d'action.
