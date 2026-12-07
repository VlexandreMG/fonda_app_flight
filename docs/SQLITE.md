# Utiliser une base SQLite avec ce projet Flight

Le projet est configuré pour MySQL par défaut. Ce guide explique comment passer à SQLite et créer ses tables.

Avec SQLite, toute la base tient dans un seul fichier. Pas besoin de serveur, d'identifiant ni de mot de passe : le fichier `.sqlite` est créé automatiquement à la première connexion.

## Prérequis

PHP doit avoir l'extension `pdo_sqlite`. Pour vérifier :

```bash
php -m | grep -i pdo_sqlite
```

Si la commande n'affiche rien, installe l'extension, par exemple `sudo apt install php-sqlite3` sous Debian/Ubuntu.

## 1. Indiquer le chemin du fichier

Dans `app/config/config.php`, remplace le bloc `'database'` par :

```php
'database' => [
    'file_path' => __DIR__ . $ds . '..' . $ds . 'database.sqlite', // => app/database.sqlite
],
```

## 2. Passer la connexion en SQLite

Dans `app/config/services.php`, mets la ligne MySQL en commentaire et active celle de SQLite :

```php
// $dsn = 'mysql:host=' . $config['database']['host'] . ';dbname=' . $config['database']['dbname'] . ';charset=utf8mb4';
$dsn = 'sqlite:' . $config['database']['file_path'];
```

Le reste du fichier ne change pas. Le service `Flight::db()` fonctionne de la même façon. L'identifiant et le mot de passe valent `null`, ce qui est normal avec SQLite.

## 3. Créer les tables

### Option A : avec un fichier `schema.sql` (recommandé)

Crée un fichier `database/schema.sql` :

```sql
CREATE TABLE IF NOT EXISTS users (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nom        TEXT NOT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
```

Puis charge-le dans la base. **Lance la commande depuis la racine du projet**, car les chemins sont relatifs :

```bash
cd /chemin/vers/flight
sqlite3 app/database.sqlite < database/schema.sql
```

Si tu obtiens `unable to open database file`, c'est que tu n'es pas à la racine : le dossier `app/` est introuvable depuis l'endroit où tu te trouves.

Si l'outil `sqlite3` n'est pas installé, PHP peut le faire :

```bash
php -r '$db = new PDO("sqlite:app/database.sqlite"); $db->exec(file_get_contents("database/schema.sql"));'
```

Grâce à `IF NOT EXISTS`, tu peux relancer la commande sans risque : les tables déjà présentes ne sont pas touchées.

### Option B : avec la commande Runway du squelette

```bash
php runway init:sample-db
```

Cette commande crée `app/database.sqlite` avec deux tables d'exemple, `posts` et `comments`. Pour créer tes propres tables à la place, modifie `app/commands/SampleDatabaseCommand.php`.

## 4. Vérifier que ça marche

Ajoute une route de test dans `app/config/routes.php` :

```php
$router->get('/test-db', function () use ($app) {
    $tables = $app->db()->fetchAll("SELECT name FROM sqlite_master WHERE type = 'table'");
    echo '<pre>' . print_r($tables, true) . '</pre>';
});
```

Lance le serveur avec `composer start`, puis ouvre `http://localhost:8000/test-db`. La liste de tes tables doit s'afficher. Supprime cette route une fois le test fait.

## À savoir

- **Droits d'écriture.** Avec Apache ou PHP-FPM, l'utilisateur du serveur web doit pouvoir écrire dans le fichier `app/database.sqlite` **et** dans le dossier `app/`, car SQLite y crée des fichiers temporaires.
- **Git.** Le `.gitignore` exclut `*.sqlite`. Pour partager la base, on versionne `database/schema.sql`. Chacun recrée ensuite sa base locale avec l'étape 3.
- **Revenir à MySQL.** Fais l'inverse de l'étape 2 et remets les clés `host`, `dbname`, `user` et `password` dans `config.php`.
