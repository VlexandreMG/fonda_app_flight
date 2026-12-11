# La liste des plats (`/plat`)

**Objectif :** afficher la liste des plats. Seuls l'`admin` et le `client` peuvent la voir.

## Avancement

| # | Fichier | Travail | État |
|---|---|---|---|
| 1 | base de données | Le rôle `client` existe | ⚠️ à corriger (il s'appelle `Clients`) |
| 2 | `app/config/routes.php` | Groupe « Admin et client » avec `/plat` | ✅ |
| 3 | `app/middlewares/AuthMiddleware.php` | Accepter une liste de rôles | ✅ |
| 4 | `app/config/routes.php` | `'admin'` devient `['admin']` | ⚠️ à faire (le site plante sans ça) |
| 5 | `app/models/Plat.php` | Requête : les plats avec leur catégorie | ⬜ |
| 6 | `app/controllers/PlatController.php` | Méthode `index()` | ⬜ |
| 7 | `app/views/plat/index.php` | Le tableau HTML | ⬜ |
| 8 | navigateur | Tester avec chaque rôle | ⬜ |

## Le trajet d'une requête

```
Navigateur : GET /plat
   │
   ▼
routes.php         trouve la route /plat
   ▼
AuthMiddleware     connecté ?              non ──> /login
   │               admin ou client ?       non ──> 403 Accès refusé
   ▼
PlatController     index() : demande les plats au modèle
   ▼
Plat.php           SELECT dans la base, renvoie la liste
   ▼
plat/index.php     fabrique le tableau HTML
   ▼
Navigateur : la page s'affiche
```

## Ce qu'on a compris

### Un groupe de routes = une salle avec un vigile

```php
$router->group('', function (Router $router) {                // la salle
    $router->get('/plat', [new PlatController(), 'index']);   // une porte dans la salle
}, [ new AuthMiddleware($app, ['admin', 'client']) ]);        // le vigile à l'entrée
```

- Le `''` est le début d'adresse commun aux routes du groupe. Vide = rien n'est ajouté.
- Le vigile contrôle **avant** que la fonction du contrôleur s'exécute.
- **Où écrire une nouvelle route ?** On se demande qui a le droit. Si un groupe correspond exactement, on l'y met. Sinon, on crée un groupe.

### Le vigile accepte une liste de rôles

| Écriture | Qui passe |
|---|---|
| `new AuthMiddleware($app)` | toute personne connectée |
| `new AuthMiddleware($app, ['admin'])` | l'admin |
| `new AuthMiddleware($app, ['admin', 'client'])` | l'admin et le client |

```php
if ($this->roles !== [] && !in_array($user['role'], $this->roles, true)) {
    // 403
}
```

Se lit : « si la liste n'est pas vide **et** que le rôle de la personne n'est pas dedans, on refuse ».

## Ce qu'il reste à faire

### Étape 1 : corriger le nom du rôle

En base, le rôle s'appelle `Clients`, alors que le code cherche `client`. `in_array` compare exactement : un client serait donc refusé.

```bash
sqlite3 app/database.sqlite "UPDATE role SET nom = 'client' WHERE nom = 'Clients';"
```

Dans `database/schema.sql`, ajouter aussi `('client')` à l'`INSERT` des rôles, pour que le rôle existe quand on recrée la base.

### Étape 4 : le groupe « Admin uniquement »

```php
}, [ new AuthMiddleware($app, 'admin') ]);      // avant
}, [ new AuthMiddleware($app, ['admin']) ]);    // après
```

### Étape 5 : le modèle `Plat.php`

Le **modèle** parle à la base. Ajouter une méthode `getPlatsAvecCategorie()` : sur le modèle de `getAllPlats()`, avec cette requête :

```sql
SELECT plat.id, plat.nom, plat.prix, categoriePlat.nom AS categorie
FROM plat
JOIN categoriePlat ON categoriePlat.id = plat.idCategorie
ORDER BY categoriePlat.nom, plat.nom
```

Le `JOIN` récupère le nom de la catégorie en une seule requête. Sans lui, il faudrait une requête par plat : c'est le piège « N+1 » du cours.

### Étape 6 : le contrôleur `PlatController.php`

Le **contrôleur** fait le lien. Ajouter une méthode `index()` qui :

1. demande les plats à `$this->platModel` ;
2. les donne à la vue `plat/index` avec `Flight::render`, comme le fait déjà `ViewCreatePlat()`.

### Étape 7 : la vue `plat/index.php`

La **vue** affiche. Elle reçoit `$plats` et doit :

1. afficher « Aucun plat pour le moment. » si `empty($plats)` ;
2. sinon, faire un `foreach` avec une ligne de tableau par plat : nom, catégorie, prix ;
3. mettre `htmlspecialchars()` autour de chaque texte affiché.

### Étape 8 : tester

| Compte | Résultat attendu sur `/plat` |
|---|---|
| pas connecté | redirection vers `/login` |
| `serveur` | 403 Accès refusé |
| `client` | la liste |
| `admin` | la liste |

## Lancer et vérifier le code

PHP **ne se compile pas**. Le serveur relit les fichiers à chaque page : on enregistre, on rafraîchit le navigateur, et c'est à jour.

Toutes les commandes se lancent depuis la racine du projet (`flight/`).

| But | Commande |
|---|---|
| Lancer le site | `composer start`, puis ouvrir http://localhost:8000 |
| Arrêter le site | `Ctrl + C` dans le terminal |
| Vérifier un fichier | `php -l app/controllers/PlatController.php` |
| Vérifier tout le code | `find app -name "*.php" -exec php -l {} \;` |

`php -l` cherche les **fautes d'écriture** (`;` ou `}` oublié), comme le ferait un compilateur. Il n'exécute rien : une méthode qui n'existe pas ou un mauvais type ne se voient qu'en ouvrant la page. Dans ce cas, Tracy affiche l'erreur avec **le fichier et la ligne**.
