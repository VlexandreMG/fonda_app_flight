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
ALTER TABLE users ADD COLUMN idRole INTEGER ;
ALTER TABLE users ADD FOREIGN KEY idRole REFERENCES role(id);
CREATE TABLE categoriePlat(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL
);
CREATE TABLE plat(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    idCategorie INTEGER NOT NULL,
    FOREIGN KEY (idCategorie) REFERENCES categoriePlat(id)
);
CREATE TABLE tableCommande(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero INTEGER NOT NULL
);
CREATE TABLE client(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL
);
CREATE TABLE commande(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date DATE NOT NULL,
    idClient INTEGER NOT NULL,
    prixTotal DECIMAL(10,2),
    FOREIGN KEY (idClient) REFERENCES client(id)

);
CREATE TABLE commandeDetail(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idCommande INTEGER NOT NULL,
    idPlat INTEGER NOT NULL,
    quantite INTEGER NOT NULL,
    pu DECIMAL(10,2) NOT NULL ,   
    FOREIGN KEY (idCommande) REFERENCES commande(id),
    FOREIGN KEY (idPlat) REFERENCES plat(id)
);
CREATE TABLE role(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT 
);
ALTER TABLE commande ADD COLUMN idTable INTEGER 
REFERENCES tableCommande(id);

BEGIN TRANSACTION;

INSERT INTO client (nom) VALUES
    ('Mina Rakoto'),
    ('Lova Rabe'),
    ('Sarah Randria');

INSERT INTO tableCommande (numero) VALUES
    (1), (2), (3), (4), (5);

INSERT INTO categoriePlat (nom) VALUES
    ('Entrées'),
    ('Plats principaux'),
    ('Desserts'),
    ('Boissons');

INSERT INTO plat (nom, prix, idCategorie)
SELECT 'Salade composée', 8500, id
FROM categoriePlat WHERE nom = 'Entrées' LIMIT 1;

INSERT INTO plat (nom, prix, idCategorie)
SELECT 'Soupe du jour', 6000, id
FROM categoriePlat WHERE nom = 'Entrées' LIMIT 1;

INSERT INTO plat (nom, prix, idCategorie)
SELECT 'Poulet grillé', 18000, id
FROM categoriePlat WHERE nom = 'Plats principaux' LIMIT 1;

INSERT INTO plat (nom, prix, idCategorie)
SELECT 'Poisson au coco', 22000, id
FROM categoriePlat WHERE nom = 'Plats principaux' LIMIT 1;

INSERT INTO plat (nom, prix, idCategorie)
SELECT 'Salade de fruits', 7000, id
FROM categoriePlat WHERE nom = 'Desserts' LIMIT 1;

INSERT INTO plat (nom, prix, idCategorie)
SELECT 'Jus frais', 5000, id
FROM categoriePlat WHERE nom = 'Boissons' LIMIT 1;

COMMIT;