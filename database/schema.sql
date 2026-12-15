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

CREATE VIEW IF NOT EXISTS ca_mois AS
    SELECT SUM(prixTotal) AS total , strftime('%Y-%m', date) AS month 
    FROM commande 
    GROUP BY strftime('%Y-%m', date) 
    ORDER BY strftime('%Y-%m', date) ASC
;
SELECT * FROM ca_mois;
CREATE VIEW IF NOT EXISTS PLAT_PLUS_VENDU AS
SELECT p.nom AS nomPlat, SUM(cd.quantite) AS quantiteTotale
FROM commande co 
JOIN "commandeDetail" cd ON cd.idCommande = co.id
JOIN plat p ON p.id = cd.idPlat GROUP BY p.nom ;
SELECT * FROM PLAT_PLUS_VENDU;

DELETE FROM "commandeDetail";
DELETE FROM "commande";

DROP TABLE commande;
CREATE TABLE commandes(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client TEXT NOT NULL,
    montant INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'en_attent',
    date_cmd TEXT NOT NULL

);