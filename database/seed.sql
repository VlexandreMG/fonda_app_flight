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

INSERT INTO role(nom) VALUES
('Clients');
WITH RECURSIVE n(i) AS (
    SELECT 1
    UNION ALL
    SELECT i + 1 FROM n WHERE i < 25
)
INSERT INTO commande (date, idClient, idTable, prixTotal)
SELECT
    date('now', '-' || i || ' day'),
    (SELECT id FROM client ORDER BY id LIMIT 1),
    (SELECT id FROM tableCommande ORDER BY id LIMIT 1),
    10000 + i * 500
FROM n;