-- Gargotte : schéma SQLite
-- À lancer depuis la racine du projet :
--   sqlite3 app/database.sqlite < database/schema.sql
-- Le script peut être relancé sans risque (IF NOT EXISTS / INSERT OR IGNORE).

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------
-- Authentification
-- ---------------------------------------------------------------

CREATE TABLE IF NOT EXISTS role (
    id  INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT    NOT NULL UNIQUE
);

INSERT OR IGNORE INTO role (nom) VALUES ('admin'), ('serveur');

CREATE TABLE IF NOT EXISTS user (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    username   TEXT    NOT NULL UNIQUE COLLATE NOCASE, -- "Rakoto" et "rakoto" = même compte
    password   TEXT    NOT NULL,                       -- hash bcrypt (password_hash), jamais en clair
    idrole     INTEGER NOT NULL REFERENCES role (id),
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Une ligne par tentative de connexion ÉCHOUÉE.
-- username = ce qui a été tapé (même si le compte n'existe pas), en minuscules.
CREATE TABLE IF NOT EXISTS login_attempt (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT    NOT NULL,
    ip       TEXT    NOT NULL,
    date     TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP -- UTC
);

CREATE INDEX IF NOT EXISTS idx_login_attempt_lookup ON login_attempt (username, ip, date);

-- Admin de départ : username « admin », mot de passe « admin123 » (À CHANGER).
-- Le mot de passe est stocké hashé : $2y$ = bcrypt, 12 = coût, puis sel + résultat.
INSERT OR IGNORE INTO user (username, password, idrole)
SELECT 'admin', '$2y$12$i1577pM9Zr9hO3xd5FiyYeRP8CSuEmK7X0XL3zvgT3jb47SRmwkcC', id
FROM role WHERE nom = 'admin';
