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
INSERT INTO commande (date, idClient, prixTotal) VALUES
    ('2026-09-05', 1, 0),   -- id 1
    ('2026-09-18', 2, 0),   -- id 2
    ('2026-10-02', 3, 0),   -- id 3
    ('2026-10-15', 1, 0),   -- id 4
    ('2026-10-27', 2, 0),   -- id 5
    ('2026-11-03', 3, 0),   -- id 6
    ('2026-11-12', 1, 0),   -- id 7
    ('2026-11-25', 2, 0),   -- id 8
    ('2026-12-01', 3, 0),   -- id 9
    ('2026-12-06', 1, 0),   -- id 10
    ('2026-12-10', 2, 0),   -- id 11
    ('2026-12-13', 3, 0);   -- id 12

INSERT INTO commandeDetail (idCommande, idPlat, quantite, pu) VALUES
    -- Commande 1
    (1, 3, 2, 18000), (1, 6, 2, 5000),
    -- Commande 2
    (2, 4, 1, 22000), (2, 1, 1, 8500), (2, 6, 1, 5000),
    -- Commande 3
    (3, 3, 1, 18000), (3, 5, 1, 7000),
    -- Commande 4
    (4, 2, 2, 6000), (4, 4, 2, 22000), (4, 6, 2, 5000),
    -- Commande 5
    (5, 3, 3, 18000), (5, 6, 3, 5000),
    -- Commande 6
    (6, 1, 2, 8500), (6, 4, 1, 22000), (6, 5, 2, 7000),
    -- Commande 7
    (7, 3, 2, 18000), (7, 2, 1, 6000), (7, 6, 2, 5000),
    -- Commande 8
    (8, 4, 3, 22000), (8, 6, 3, 5000),
    -- Commande 9
    (9, 3, 1, 18000), (9, 1, 1, 8500), (9, 6, 1, 5000),
    -- Commande 10
    (10, 4, 2, 22000), (10, 5, 2, 7000), (10, 6, 2, 5000),
    -- Commande 11
    (11, 3, 4, 18000), (11, 2, 2, 6000), (11, 6, 4, 5000),
    -- Commande 12
    (12, 4, 1, 22000), (12, 3, 1, 18000), (12, 5, 2, 7000);

UPDATE commande
SET prixTotal = (
    SELECT SUM(quantite * pu)
    FROM commandeDetail
    WHERE commandeDetail.idCommande = commande.id
);