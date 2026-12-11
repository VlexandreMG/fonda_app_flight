# Autorisation : la méthode, appliquée à la Gargotte

Ce document fait deux choses :

1. Il présente une **méthode de conception de l'autorisation** réutilisable dans n'importe quel projet web, quel que soit le langage ou le framework.
2. Il l'**applique pas à pas** à la Gargotte. Le résultat est la conception complète du module, plus une feuille de route pour le coder.

Il ne contient pas le code : la partie 8 dit quoi coder, dans quel ordre, et comment vérifier chaque étape.

---

## 0. Le modèle mental

Avant chaque action, le serveur répond à trois questions :

```
  QUI es-tu ?          ->  l'utilisateur connecté et son rôle   (réglé par l'authentification)
  Que veux-tu FAIRE ?  ->  l'action
  SUR QUOI ?           ->  la ressource : à qui est-elle ? dans quel état ?
```

Une décision d'autorisation combine donc **trois niveaux** :

| Niveau | Question | Où on le vérifie en général |
|---|---|---|
| 1. **Rôle** | Ce type d'utilisateur peut-il faire cette action ? | Avant la route (middleware) |
| 2. **Propriété** | Cette ressource est-elle à lui ? | Dans la requête SQL |
| 3. **État** | La ressource est-elle dans un état qui le permet ? | Dans la requête SQL |

Et deux règles d'or :
- **Tout est interdit par défaut** : on ouvre explicitement ce qui est permis.
- **On vérifie côté serveur, à chaque requête.** Cacher un bouton n'est qu'un confort.

## La méthode en 7 étapes

```
1. Lister les ACTEURS
2. Lister les RESSOURCES
3. Lister les ACTIONS par ressource, et leur donner un nom
4. Faire la MATRICE rôle × action                       -> niveau 1
5. Écrire les règles de PROPRIÉTÉ et d'ÉTAT             -> niveaux 2 et 3
   puis en déduire les COLONNES nécessaires en base
6. Décider OÙ chaque règle est vérifiée dans le code, et avec quelle RÉPONSE
7. Écrire les TESTS : essayer de tricher
```

---

## 1. Les acteurs

> **Question à se poser :** qui utilise l'application, y compris quelqu'un qui n'est pas connecté ?

| Acteur | Description |
|---|---|
| **visiteur** | pas connecté |
| **client** | a un compte, commande lui-même depuis l'appli |
| **serveur** | traite les commandes : accepte, livre, encaisse |
| **admin** | gère la carte, les tables, le personnel ; voit tout |

Ça fait trois rôles en base (`client`, `serveur`, `admin`). Le visiteur n'est pas un rôle : c'est l'absence de session.

> **Piège évité, « trop de rôles »** : on ne crée pas de rôle `caissier` ou `cuisinier` tant qu'aucune règle ne les distingue d'un serveur.

## 2. Les ressources

> **Question à se poser :** sur quoi les acteurs agissent-ils ? En première approche, ce sont les tables.

| Ressource | Table(s) |
|---|---|
| Compte | `user`, `role` |
| Fiche client | `client` |
| Carte | `categoriePlat`, `plat` |
| Tables du restaurant | `tableResto` |
| Panier / Commande | `commande`, `commandeDetail` (un panier est une commande à l'état `panier`) |
| Tableau de bord | (calculé à partir des commandes) |

## 3. Les actions, nommées

> **Question à se poser :** pour chaque ressource, que peut-on faire ? On donne à chaque action un nom stable, `ressource.verbe`. C'est ce nom qu'on vérifiera dans le code, jamais directement un rôle.

| Ressource | Actions |
|---|---|
| Compte | `compte.inscrire` (s'inscrire soi-même), `compte.creer` (créer un compte pour le personnel) |
| Carte | `carte.voir`, `carte.gerer` (ajouter ou modifier des plats et catégories) |
| Tables | `table.gerer` |
| Panier | `panier.gerer` (ajouter, retirer, vider) |
| Commande | `commande.valider`, `commande.annuler`, `commande.voir`, `commande.accepter`, `commande.refuser`, `commande.livrer`, `commande.encaisser` |
| Tableau de bord | `dashboard.voir` |

> **Pourquoi des noms d'action plutôt que des rôles dans le code ?**
> `if ($user['role'] === 'admin')` éparpillé dans 30 fichiers devient ingérable le jour où un rôle change. Avec `can($user, 'commande.livrer')`, la règle se modifie à **un seul endroit**, la matrice.

## 4. La matrice rôle × action (niveau 1)

> **Question à se poser :** pour chaque action, quels rôles ont le droit, **dans au moins un cas** ? Les cas particuliers (propriété, état) viennent à l'étape 5.

| Action | visiteur | client | serveur | admin |
|---|:-:|:-:|:-:|:-:|
| `compte.inscrire` | ✅ | | | |
| `compte.creer` | | | | ✅ |
| `carte.voir` | | ✅ | ✅ | ✅ |
| `carte.gerer` | | | | ✅ |
| `table.gerer` | | | | ✅ |
| `panier.gerer` | | ✅ | | |
| `commande.valider` | | ✅ | | |
| `commande.annuler` | | ✅ | | ✅ |
| `commande.voir` | | ✅ | ✅ | ✅ |
| `commande.accepter` | | | ✅ | ✅ |
| `commande.refuser` | | | ✅ | ✅ |
| `commande.livrer` | | | ✅ | ✅ |
| `commande.encaisser` | | | ✅ | ✅ |
| `dashboard.voir` | | | | ✅ |

Deux choix à noter :
- `compte.creer` (admin) sert uniquement à créer du **personnel** (`admin`, `serveur`). Les clients passent par `compte.inscrire`, qui crée aussi leur fiche `client`. Sinon on risquerait d'avoir un compte client sans fiche client.
- L'admin peut annuler une commande. Par exemple, un client a validé par erreur et l'a signalé à l'accueil.

## 5. Les règles de propriété et d'état (niveaux 2 et 3)

> **Question à se poser :** pour chaque ✅ de la matrice, est-ce que c'est « toujours » ou « seulement si… » ? Chaque « seulement si » est une règle. Pour chaque règle : **quelle information le serveur doit-il lire en base pour décider ?**

### 5.1 Le cycle de vie d'une commande

```
            client                client                 serveur                   serveur          serveur
 (rien) ──panier.gerer──> [panier] ──valider──> [envoyee] ──accepter──> [en_preparation] ──livrer──> [livree] ──encaisser──> [payee]
                              │                     │
                         vider = suppr.        annuler (client)
                                               refuser (serveur)
                                                    ▼
                                               [annulee]
```

Une machine à états s'écrit le plus clairement sous forme de **tableau de transitions**. C'est lui qu'on codera :

| Action | État de départ | État d'arrivée | Qui | Condition de propriété | Autre condition | Effet en plus |
|---|---|---|---|---|---|---|
| `panier.gerer` | `panier` | `panier` | client | c'est **son** panier | le plat existe | crée le panier s'il n'existe pas |
| `commande.valider` | `panier` | `envoyee` | client | c'est **son** panier | une table est choisie ; au moins 1 ligne | fige les prix et le total ; `dateEnvoi` |
| `commande.annuler` | `envoyee` | `annulee` | client | c'est **sa** commande | — | — |
| | `envoyee`, `en_preparation` | `annulee` | admin | — | — | — |
| `commande.refuser` | `envoyee` | `annulee` | serveur, admin | — | — | — |
| `commande.accepter` | `envoyee` | `en_preparation` | serveur, admin | — (personne ne la possède encore) | — | **`idServeur` = lui** |
| `commande.livrer` | `en_preparation` | `livree` | serveur | il **est** son `idServeur` | — | — |
| | | | admin | — | — | — |
| `commande.encaisser` | `livree` | `payee` | serveur | il **est** son `idServeur` | — | — |
| | | | admin | — | — | — |

Ce qu'on voit est visible par chacun selon ces règles :

| Qui | Commandes visibles (`commande.voir`) |
|---|---|
| client | celles dont **il** est le client (paniers exclus de la liste « Mes commandes ») |
| serveur | toutes celles à l'état `envoyee` (à prendre) + celles dont **il** est `idServeur` |
| admin | toutes |

### 5.2 Des règles aux colonnes

| Règle | Ce que le serveur doit lire | Colonne nécessaire |
|---|---|---|
| « son panier / sa commande » (client) | qui est le client de la commande, et quel client correspond au compte connecté | `commande.idClient` → `client.id` **et** `client.idUser` → `user.id` |
| « il est son serveur » | qui a accepté la commande | `commande.idServeur` → `user.id`, **facultatif** (vide tant que personne ne l'a acceptée) |
| toutes les conditions d'état | l'état actuel | `commande.statut`, avec un `CHECK` qui limite les valeurs possibles |
| « une table est choisie » | la table | `commande.idTable` → `tableResto.id`, **facultatif** (vide au stade du panier) |
| « fige les prix » | le prix au moment de l'envoi | `commandeDetail.pu` (existe déjà) |
| le rôle `client` existe | — | ligne `'client'` dans `role` |

La chaîne qui relie la session à une commande :

```
$_SESSION['user_id'] ──> user.id ──> client.idUser ──> client.id ──> commande.idClient
```

### 5.3 Le schéma qui en découle

Seules les tables touchées par l'autorisation sont détaillées ici.

**`role`** : ajouter `'client'` dans l'`INSERT OR IGNORE`.

**`client`**

| Colonne | Type / contrainte | Pourquoi |
|---|---|---|
| `id` | clé primaire | |
| `nom` | `TEXT NOT NULL` | nom affiché |
| `idUser` | `INTEGER NOT NULL UNIQUE`, clé étrangère vers `user(id)` | **propriété** : un compte = un client, et tout passe par l'appli |

**`tableResto`** (anciennement `table`, qui est un mot réservé du SQL)

| Colonne | Type / contrainte |
|---|---|
| `id` | clé primaire |
| `numero` | `INTEGER NOT NULL UNIQUE` |

**`commande`**

| Colonne | Type / contrainte | Pourquoi |
|---|---|---|
| `id` | clé primaire | |
| `idClient` | `NOT NULL`, clé étrangère vers `client(id)` | **propriété** côté client |
| `idServeur` | **facultatif**, clé étrangère vers `user(id)` | **propriété** côté serveur |
| `idTable` | **facultatif**, clé étrangère vers `tableResto(id)` | obligatoire seulement à la validation (règle vérifiée par le code) |
| `statut` | `TEXT NOT NULL DEFAULT 'panier'` + `CHECK (statut IN ('panier','envoyee','en_preparation','livree','payee','annulee'))` | **état** ; la base refuse toute autre valeur |
| `prixTotal` | `DECIMAL(10,2)` | calculé à la validation |
| `dateCreation` | `TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP` | |
| `dateEnvoi` | `TEXT`, facultatif | ordre d'arrivée dans la file des serveurs |

**`commandeDetail`** : ajouter `UNIQUE (idCommande, idPlat)`. Un plat ajouté deux fois augmente la quantité au lieu de créer une deuxième ligne.

**Tous les `CREATE TABLE`** : avec `IF NOT EXISTS`, pour que le script soit relançable.

> **Défense en profondeur** : le `CHECK` sur `statut` et les clés étrangères ne remplacent pas les vérifications du code, ils les **doublent**. Si le code a un bug, la base refuse quand même une donnée absurde.

---

## 6. Où vérifier chaque règle, et quoi répondre

> **Question à se poser :** à quel endroit du code chaque niveau est-il vérifié, et quelle réponse reçoit l'utilisateur quand c'est refusé ?

### 6.1 La répartition

| Niveau | Où | Comment |
|---|---|---|
| 1. Rôle | **`AuthMiddleware`**, avant chaque route | `new AuthMiddleware($app, 'commande.livrer')` : il lit la matrice et refuse si le rôle n'y est pas |
| 2. Propriété | **modèle `Commande`**, dans le `WHERE` | ex. `... WHERE id = ? AND idClient = ?` |
| 3. État | **modèle `Commande`**, dans le `WHERE` de l'`UPDATE` | ex. `UPDATE commande SET statut='livree' WHERE id = ? AND statut = 'en_preparation' AND idServeur = ?` |
| Confort | **vues** | `can($user, 'commande.livrer')` pour afficher ou non un bouton |

> **Pourquoi vérifier l'état dans le `WHERE` de l'`UPDATE` ?**
> Si on lit d'abord l'état (`SELECT`), puis qu'on fait l'`UPDATE` dans une deuxième requête, deux serveurs peuvent passer le test en même temps, et les deux « acceptent ». En mettant la condition **dans** l'`UPDATE`, la base garantit qu'un seul réussit. On sait lequel en regardant le **nombre de lignes modifiées** : 1, c'est réussi ; 0, c'est refusé.

### 6.2 Le fichier central des droits

- `app/config/permissions.php` **retourne la matrice** de l'étape 4, sous forme de tableau `action => [rôles]`.
- Une fonction **`can(?array $user, string $action): bool`** :
  - action absente de la matrice → `false` (interdit par défaut) ;
  - visiteur (`$user === null`) → vrai seulement si l'action est publique (`compte.inscrire`) ;
  - sinon → vrai si `$user['role']` est dans la liste.
- `AuthMiddleware` utilise `can()`. Les vues reçoivent aussi `can()`, pour cacher les boutons.

### 6.3 Les réponses

| Situation | HTML | API (`/api/...`) |
|---|---|---|
| Pas connecté | redirection vers `/login` | **401** `{"error": "Non authentifié"}` |
| Rôle insuffisant (niveau 1) | **403** « Accès refusé » | **403** `{"error": "Accès refusé"}` |
| Ressource pas à lui, ou inexistante (niveau 2) | **404** « Commande introuvable » | **404** |
| Bonne ressource, mauvais état (niveau 3) | message d'erreur « Cette commande a déjà été prise / n'est plus modifiable », puis retour à la page | **409** |

> **Pourquoi 404 et pas 403 pour la commande d'un autre ?**
> Un 403 confirme que la commande n°15 existe. Un 404 ne révèle rien. On ne donne pas d'information à quelqu'un qui teste des identifiants dans l'adresse.

### 6.4 Les routes

| Méthode | URL | Droit vérifié par le middleware | Contrôle supplémentaire dans le modèle |
|---|---|---|---|
| GET/POST | `/login` | (public) | |
| GET/POST | `/inscription` | `compte.inscrire` (visiteur) | rôle **forcé** à `client`, **sans lire** de rôle dans le formulaire |
| POST | `/logout` | connecté | |
| GET/POST | `/register` | `compte.creer` | rôle choisi parmi `admin` / `serveur` uniquement |
| GET | `/carte` | `carte.voir` | |
| POST | `/panier/ajouter` | `panier.gerer` | panier **du client connecté** |
| POST | `/panier/retirer/@idPlat` | `panier.gerer` | idem |
| POST | `/panier/vider` | `panier.gerer` | idem |
| GET | `/panier` | `panier.gerer` | idem |
| POST | `/panier/valider` | `commande.valider` | panier du client ; table existante ; au moins 1 ligne |
| GET | `/commandes` | `commande.voir` | liste filtrée selon le rôle (5.1) |
| GET | `/commandes/@id` | `commande.voir` | **visible** par lui, sinon 404 |
| POST | `/commandes/@id/annuler` | `commande.annuler` | client : la sienne et `envoyee` ; admin : `envoyee` ou `en_preparation` |
| POST | `/commandes/@id/accepter` | `commande.accepter` | `envoyee` → `en_preparation`, `idServeur` = lui |
| POST | `/commandes/@id/refuser` | `commande.refuser` | `envoyee` |
| POST | `/commandes/@id/livrer` | `commande.livrer` | `en_preparation` + (`idServeur` = lui, ou admin) |
| POST | `/commandes/@id/encaisser` | `commande.encaisser` | `livree` + (`idServeur` = lui, ou admin) |
| GET | `/api/commandes/envoyees` | `commande.accepter` | renvoie du JSON |

> **Règle de vérification** : *aucune* route en dehors de `/login` et `/inscription` ne doit être accessible sans middleware. On le vérifie à la fin avec `php runway routes`, qui liste les routes et leurs middlewares.

### 6.5 Le menu selon le rôle

Le menu (dans `layout.php`) n'affiche que les liens autorisés, grâce à `can()` :

| Lien | Droit |
|---|---|
| La carte | `carte.voir` |
| Mon panier | `panier.gerer` |
| Commandes / Mes commandes | `commande.voir` (le libellé change selon le rôle) |
| Créer un compte | `compte.creer` |
| S'inscrire (page de connexion) | `compte.inscrire` |

---

## 7. Les tests : essayer de tricher

> **Question à se poser :** pour chaque règle, comment un utilisateur malin la contournerait-il ? Changer un identifiant dans l'adresse, envoyer un formulaire à la main, appeler une route directement, rejouer une action déjà faite, agir à deux en même temps…

Comptes de test : `clientA`, `clientB`, `serveurA`, `serveurB`, `admin`.

| # | Tentative | Résultat attendu | Niveau testé |
|---|---|---|---|
| 1 | Visiteur ouvre `/carte` | redirection `/login` | connexion |
| 2 | Visiteur appelle `/api/commandes/envoyees` | **401** JSON | API |
| 3 | `clientA` appelle `/api/commandes/envoyees` | **403** JSON | API + rôle |
| 4 | Inscription en ajoutant à la main `idrole=1` au formulaire | compte créé **en tant que client** | rôle envoyé par le client |
| 5 | `serveurA` ouvre `/panier` | **403** | rôle |
| 6 | `clientA` envoie `POST /commandes/1/livrer` | **403** | rôle (contrôle pas seulement dans l'interface) |
| 7 | `clientB` ouvre `/commandes/{id d'une commande de clientA}` | **404** | propriété (id dans l'adresse) |
| 8 | `clientB` envoie `POST /commandes/{id de clientA}/annuler` | **404** | propriété |
| 9 | `serveurB` envoie `POST /commandes/{id acceptée par serveurA}/livrer` | **404** | propriété côté serveur |
| 10 | `clientA` valide son panier sans table, ou avec `idTable=999` | refus avec message | état / donnée |
| 11 | `clientA` annule une commande déjà `en_preparation` | refus avec message | état |
| 12 | `serveurA` et `serveurB` acceptent la même commande | **un seul** réussit, l'autre lit « déjà prise » | concurrence |
| 13 | `serveurA` livre deux fois la même commande | la 2ᵉ fois est refusée | état (rejouer une action) |
| 14 | `admin` livre la commande de `serveurA` | accepté | exception admin |
| 15 | Parcours complet : panier → valider → accepter → livrer → encaisser | `clientA` voit chaque état, puis `payee` | fonctionnel |

Chacun de ces tests est un bon candidat pour ta fiche « Test de sécurité réalisé et résultat ». Le 7 est exactement l'exemple de ton prof.

---

## 8. Feuille de route pour coder

Chaque étape est petite et vérifiable. **Ne passe à la suivante que quand la vérification passe.**

| Étape | Fichiers | Ce que tu dois obtenir | Comment vérifier |
|---|---|---|---|
| **A. Schéma** | `database/schema.sql` | Le schéma de la partie 5.3, plus quelques catégories, plats et tables de démo | `rm app/database.sqlite && sqlite3 app/database.sqlite < database/schema.sql` sans erreur, puis `.tables` |
| **B. Matrice + `can()`** | `app/config/permissions.php`, `AuthMiddleware.php` (méthode statique `can`) | La matrice de la partie 4 et la fonction de la partie 6.2 | Un `php -r` qui appelle `can()` avec chaque rôle sur 2 ou 3 actions |
| **C. Middleware par droit** | `AuthMiddleware.php`, `routes.php` | Le constructeur prend une **action** au lieu d'un rôle ; JSON 401/403 si l'URL commence par `/api/` | `/register` en serveur → 403 ; en admin → OK |
| **D. Inscription client** | `AuthController.php`, `User.php`, vue `auth/inscription.php` | `/inscription` crée `user` + `client` dans une transaction, rôle forcé | Test 4 ; la ligne apparaît dans `client` avec le bon `idUser` |
| **E. La carte + le menu** | `models/Plat.php`, `CommandeController.php`, vue `carte.php`, `layout.php` | Liste des plats par catégorie ; menu filtré par `can()` | Test 1 ; le menu diffère entre client, serveur et admin |
| **F. Le panier** | `models/Commande.php`, `CommandeController.php`, vue `panier.php` | Ajouter, retirer, vider, toujours sur le panier **du client connecté** | Test 5 ; deux clients ont deux paniers séparés |
| **G. Valider** | idem | Transition `panier` → `envoyee` (partie 5.1) | Test 10 |
| **H. Voir les commandes** | idem, vues `commandes/liste.php` et `detail.php` | Liste et détail filtrés selon le rôle | Tests 7 et 8 |
| **I. Actions serveur** | idem | Accepter, refuser, livrer, encaisser, annuler, chacune avec un `UPDATE ... WHERE` conditionnel | Tests 6, 9, 11, 12, 13, 14, 15 |
| **J. API + rafraîchissement** | route `/api/...`, `public/js/commandes.js` | La liste des commandes `envoyee` en JSON, et la page serveur qui se met à jour toutes les 10 s | Tests 2 et 3 |
| **K. Contrôle final** | — | Toutes les routes ont un middleware | `php runway routes` ; on rejoue les 15 tests |

---

## À retenir pour tes futurs projets

1. **Trois questions** : qui ? quelle action ? sur quoi ?
2. **Trois niveaux** : rôle (middleware), propriété (`WHERE`), état (`WHERE` de l'`UPDATE`).
3. **Nommer les actions** (`ressource.verbe`) et vérifier des actions, jamais des rôles éparpillés dans le code.
4. **Une seule matrice**, dans un seul fichier. Tout est interdit par défaut.
5. **Chaque règle de propriété ou d'état exige une colonne** : on conçoit le schéma à partir des règles.
6. **Les conditions d'état vont dans l'`UPDATE`**, puis on regarde le nombre de lignes modifiées.
7. **404 pour ce qui n'est pas à lui**, 403 pour un rôle insuffisant, 401 pour l'API sans connexion.
8. **L'interface cache, le serveur interdit.**
9. **Tester en trichant** : changer un id, envoyer un formulaire à la main, rejouer une action, agir à deux en même temps.
