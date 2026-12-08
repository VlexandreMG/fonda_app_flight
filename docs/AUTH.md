# Authentification : fichiers et fonctionnement

Ce document décrit le rôle de chaque fichier de l'authentification et ce qui se passe, étape par étape, quand on se connecte, qu'on ouvre une page protégée, qu'on crée un compte ou qu'on se déconnecte.

## Vue d'ensemble

```
            Navigateur
                │  requête HTTP
                ▼
   public/index.php ──> app/config/bootstrap.php
                              │ charge
                              ├── config.php      (base_url, chemin de la base)
                              ├── services.php    (connexion SQLite + session)
                              └── routes.php      (quelle URL -> quel code)
                                        │
                     ┌──────────────────┼────────────────────┐
                     ▼                  ▼                    ▼
              routes publiques   AuthMiddleware        AuthMiddleware('admin')
              /login             / , /logout           /register
                     │                  │                    │
                     └──────────> AuthController <───────────┘
                                   │            │
                                   ▼            ▼
                           models/User.php   views/*.php
                                   │            │
                                   ▼            ▼
                           app/database.sqlite   page HTML renvoyée
```

## Rôle de chaque fichier

### Base de données

| Fichier | Rôle |
|---|---|
| `database/schema.sql` | Crée les tables `role`, `user` et `login_attempt`. Ajoute les rôles `admin` et `serveur`, ainsi qu'un admin de départ (`admin` / `admin123`, mot de passe stocké hashé). Peut être relancé sans risque. |
| `app/database.sqlite` | Le fichier de la base, créé par `sqlite3 app/database.sqlite < database/schema.sql`. |

Les tables :

```
role           (id, nom)                                  admin, serveur
user           (id, username, password, idrole, created_at)
               username : unique, sans tenir compte des majuscules
               password : hash bcrypt, jamais en clair
login_attempt  (id, username, ip, date)                   une ligne par connexion ÉCHOUÉE
```

### Configuration

| Fichier | Rôle |
|---|---|
| `app/config/services.php` | Ouvre la connexion SQLite (`$app->db()`) et active les clés étrangères. Démarre la session PHP avec un cookie sécurisé : `httponly` (illisible par le JavaScript), `samesite=Lax` (pas envoyé depuis un autre site) et `secure` en HTTPS. |
| `app/config/routes.php` | Associe chaque URL à une méthode du contrôleur et place les routes dans trois groupes : publiques, connecté, admin. |

Les routes :

| Méthode | URL | Accès | Méthode appelée |
|---|---|---|---|
| GET | `/login` | public | `showLogin()` |
| POST | `/login` | public | `login()` |
| GET | `/` | connecté | `render('home')` |
| POST | `/logout` | connecté | `logout()` |
| GET | `/register` | admin | `showRegister()` |
| POST | `/register` | admin | `register()` |

### Code

| Fichier | Rôle |
|---|---|
| `app/middlewares/AuthMiddleware.php` | S'exécute **avant** chaque route protégée. Vérifie dans l'ordre : que la session n'a pas expiré (30 min d'inactivité), que l'utilisateur est connecté et que son compte existe toujours en base, puis, si on le demande, qu'il a le bon rôle. Ensuite, il range l'utilisateur dans `$app->get('user')`. Il s'utilise de deux façons : `new AuthMiddleware($app)` pour exiger une connexion, `new AuthMiddleware($app, 'admin')` pour exiger en plus le rôle admin. |
| `app/controllers/AuthController.php` | Reçoit les requêtes. Affiche et traite le formulaire de connexion, la déconnexion et le formulaire de création de compte. Contient aussi de petits outils : `render()` (affiche une vue dans le layout), `input()` (lit un champ POST), `flash()` (message affiché une fois), `csrfToken()` et `checkCsrf()` (protection CSRF). |
| `app/models/User.php` | Toutes les requêtes SQL, toujours préparées avec des `?`. Gère les utilisateurs (`findByUsername`, `findById`, `usernameExists`, `create`, `updatePassword`), les rôles (`roles`, `roleExists`) et les tentatives échouées (`isBlocked`, `recordFailedLogin`, `clearFailedLogins`). C'est ici que le mot de passe est hashé, avec `password_hash`. |

### Affichage

| Fichier | Rôle |
|---|---|
| `app/views/layout.php` | Le cadre commun à toutes les pages : `<head>`, barre du haut (nom, rôle, lien « Créer un compte » pour l'admin, bouton Déconnexion), message flash, puis le contenu de la page. |
| `app/views/auth/login.php` | Formulaire de connexion. Après une erreur, le username reste rempli. |
| `app/views/auth/register.php` | Formulaire de création de compte : username, mot de passe, confirmation, rôle. Chaque champ fautif affiche son message en dessous, et les champs déjà remplis le restent, sauf les mots de passe. |
| `app/views/home.php` | Page d'accueil protégée : « Bonjour, X ». |
| `public/css/app.css` | Le style. |

Dans les vues, tout texte qui vient de l'utilisateur passe par `$e(...)`, qui l'échappe en HTML. Un username comme `<script>` s'affiche donc comme du texte et ne s'exécute pas.

## Les workflows

### 1. Connexion (`POST /login`)

```
Formulaire envoyé
   │
   ▼
Jeton CSRF valide ? ──non──> message « Le formulaire a expiré » ──> /login
   │ oui
   ▼
Champs remplis ? ──non──> « Identifiants incorrects. » (422)
   │ oui
   ▼
5 échecs ou plus en 15 min        ──oui──> « Trop de tentatives… » (429)
pour ce username + cette IP ?              même avec le bon mot de passe
   │ non
   ▼
findByUsername()  +  password_verify(mot de passe tapé, hash en base)
   │
   ├── compte inexistant OU mauvais mot de passe
   │      ──> recordFailedLogin()
   │      ──> « Identifiants incorrects. » (401), même message dans les deux cas
   │
   └── OK
          ──> clearFailedLogins()           le compteur repart à zéro
          ──> session_regenerate_id()       nouvel identifiant de session
          ──> $_SESSION['user_id'] = id
          ──> message « Bienvenue, X ! » ──> redirection vers /
```

Quand le compte n'existe pas, `password_verify` est quand même appelé, avec un faux hash (`DUMMY_HASH`). La réponse prend alors le même temps qu'avec un vrai compte, et on ne peut pas deviner les comptes existants en mesurant le temps de réponse.

**Comment le mot de passe est vérifié.** Le hash stocké contient l'algorithme, le coût et le sel :
`$2y$` (bcrypt) `12$` (coût) `sel de 22 caractères` `résultat`.
`password_verify` relit ces informations, refait le calcul avec le mot de passe tapé et compare. Le mot de passe n'est jamais « déchiffré ».

### 2. Ouverture d'une page protégée (ex. `GET /`)

```
Requête
   │
   ▼
AuthMiddleware::before()
   │
   ├── plus de 30 min depuis la dernière action ?
   │      ──oui──> session vidée ──> « Votre session a expiré… » ──> /login
   │
   ├── pas de user_id en session, ou compte supprimé ?
   │      ──oui──> « Connectez-vous pour accéder à cette page. » ──> /login
   │
   ├── rôle exigé (ex. 'admin') différent du rôle en base ?
   │      ──oui──> 403 « Accès refusé »
   │
   └── OK ──> last_activity = maintenant
            ──> $app->set('user', $user)
            ──> la route s'exécute
```

Le rôle est toujours relu **en base**, jamais pris dans une donnée envoyée par le navigateur. Un changement de rôle ou une suppression de compte s'applique dès la requête suivante.

### 3. Création d'un compte par l'admin (`POST /register`)

```
Formulaire envoyé
   │
   ▼
AuthMiddleware('admin') : connecté ET admin ? ──non──> 403 ou /login
   │ oui
   ▼
Jeton CSRF valide ? ──non──> /register avec message
   │ oui
   ▼
Validation côté serveur (une erreur par champ) :
   username          3 à 30 caractères [A-Za-z0-9_.], pas déjà pris
   password          8 à 72 caractères
   password_confirm  identique à password
   idrole            nombre entier qui EXISTE dans la table role
   │
   ├── erreurs ──> formulaire réaffiché (422), messages sous les champs,
   │               username et rôle restent remplis
   │
   └── OK ──> User::create()  (password_hash ici)
           ──> message « Le compte « X » a été créé. »
           ──> redirection vers /register
```

La redirection après l'enregistrement (motif *Post/Redirect/Get*) évite de recréer le compte si l'utilisateur rafraîchit la page.

### 4. Déconnexion (`POST /logout`)

```
Bouton « Déconnexion » (formulaire POST avec jeton CSRF)
   │
   ▼
AuthMiddleware : connecté ? ──> Jeton CSRF valide ?
   │ oui
   ▼
$_SESSION vidée + session_regenerate_id()
   ──> « Vous êtes déconnecté. » ──> /login
```

La déconnexion se fait en POST et non par un lien : un autre site ne peut pas déconnecter l'utilisateur en affichant simplement une image ou un lien vers `/logout`.

## Les pièges du cours et leur parade

| Piège (besoin 1 : Authentification) | Où c'est traité |
|---|---|
| Mot de passe en clair en base | `User::create()` avec `password_hash`, et `password_verify` dans `AuthController::login()` |
| Jeton sans date d'expiration | `AuthMiddleware` : expiration après 30 min d'inactivité ; cookie de session supprimé à la fermeture du navigateur |
| Erreur trop précise (« e-mail inconnu ») | `AuthController::login()` : toujours « Identifiants incorrects. », avec le même temps de réponse grâce à `DUMMY_HASH` |
| Aucune limite de tentatives | Table `login_attempt` + `User::isBlocked()` : 5 échecs par username + IP en 15 min |
| Secret JWT écrit dans le code | Pas de JWT : sessions PHP côté serveur |

Autres protections :

| Risque | Parade |
|---|---|
| Faux formulaire envoyé depuis un autre site (CSRF) | Jeton `csrf_token` caché dans chaque formulaire POST, vérifié par `checkCsrf()` |
| Vol de session après la connexion | `session_regenerate_id(true)` à la connexion et à la déconnexion |
| Injection SQL | Requêtes préparées (`?`) dans `User.php` |
| Injection HTML/JS (XSS) | `$e(...)` dans les vues ; cookie de session `httponly` |
| Rôle modifié dans le formulaire | `roleExists()` vérifie l'id en base ; le rôle de l'utilisateur connecté est toujours relu en base |

## Mise en route

```bash
sudo phpenmod pdo_sqlite                              # une seule fois : active le pilote SQLite de PHP
sqlite3 app/database.sqlite < database/schema.sql     # depuis la racine du projet
composer start                                        # http://localhost:8000
```

Connexion avec **admin / admin123**. Ce mot de passe est à changer : la page de changement de mot de passe arrivera avec le besoin 9 (Profil).

## Ce qui n'est pas encore fait

- **Mot de passe oublié** et **vérification de l'e-mail** : laissés de côté, la table `user` n'a pas de colonne e-mail.
- **Changement de mot de passe** : prévu avec le besoin 9 (Profil et paramètres).
