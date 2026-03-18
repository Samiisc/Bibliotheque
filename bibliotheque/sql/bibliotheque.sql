-- ============================================================
--  PROJET : Système de Gestion de Bibliothèque Universitaire
--  SGBD   : MySQL 5.7+ / MariaDB 10+  (phpMyAdmin)
--  Auteur : Bachelor 3
-- ============================================================

CREATE DATABASE IF NOT EXISTS `bibliotheque`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `bibliotheque`;

-- ============================================================
-- TABLES
-- ============================================================

CREATE TABLE IF NOT EXISTS `AUTEUR` (
    `id_auteur`   INT          NOT NULL AUTO_INCREMENT,
    `nom`         VARCHAR(100) NOT NULL,
    `prenom`      VARCHAR(100) NOT NULL,
    `nationalite` VARCHAR(80)  NOT NULL,
    CONSTRAINT `PK_AUTEUR` PRIMARY KEY (`id_auteur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `LIVRE` (
    `id_livre`          INT          NOT NULL AUTO_INCREMENT,
    `titre`             VARCHAR(255) NOT NULL,
    `annee_publication` INT          NOT NULL,
    `id_auteur`         INT          NOT NULL,
    CONSTRAINT `PK_LIVRE`       PRIMARY KEY (`id_livre`),
    CONSTRAINT `FK_LIVRE_AUTEUR` FOREIGN KEY (`id_auteur`)
        REFERENCES `AUTEUR`(`id_auteur`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ABONNE` (
    `id_abonne` INT          NOT NULL AUTO_INCREMENT,
    `nom`       VARCHAR(100) NOT NULL,
    `prenom`    VARCHAR(100) NOT NULL,
    `email`     VARCHAR(150) NOT NULL,
    CONSTRAINT `PK_ABONNE`    PRIMARY KEY (`id_abonne`),
    CONSTRAINT `UQ_ABONNE_EMAIL` UNIQUE (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `EMPRUNT` (
    `id_emprunt`   INT  NOT NULL AUTO_INCREMENT,
    `id_livre`     INT  NOT NULL,
    `id_abonne`    INT  NOT NULL,
    `date_emprunt` DATE NOT NULL DEFAULT (CURRENT_DATE),
    `date_retour`  DATE NULL DEFAULT NULL,
    CONSTRAINT `PK_EMPRUNT`        PRIMARY KEY (`id_emprunt`),
    CONSTRAINT `FK_EMPRUNT_LIVRE`  FOREIGN KEY (`id_livre`)
        REFERENCES `LIVRE`(`id_livre`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `FK_EMPRUNT_ABONNE` FOREIGN KEY (`id_abonne`)
        REFERENCES `ABONNE`(`id_abonne`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INDEX
-- ============================================================

CREATE INDEX `IDX_LIVRE_AUTEUR`     ON `LIVRE`   (`id_auteur`);
CREATE INDEX `IDX_EMPRUNT_LIVRE`    ON `EMPRUNT` (`id_livre`);
CREATE INDEX `IDX_EMPRUNT_ABONNE`   ON `EMPRUNT` (`id_abonne`);
CREATE INDEX `IDX_EMPRUNT_RETOUR`   ON `EMPRUNT` (`date_retour`);

-- ============================================================
-- VUES
-- ============================================================

-- Vue : liste des livres avec leur auteur et statut de dispo
CREATE OR REPLACE VIEW `VUE_LIVRES_DISPONIBILITE` AS
SELECT
    l.id_livre,
    l.titre,
    l.annee_publication,
    CONCAT(a.prenom, ' ', a.nom) AS auteur,
    a.nationalite,
    CASE
        WHEN EXISTS (
            SELECT 1 FROM `EMPRUNT` e
            WHERE e.id_livre = l.id_livre AND e.date_retour IS NULL
        ) THEN 'Emprunté'
        ELSE 'Disponible'
    END AS statut
FROM `LIVRE` l
JOIN `AUTEUR` a ON a.id_auteur = l.id_auteur;

-- Vue : emprunts actifs
CREATE OR REPLACE VIEW `VUE_EMPRUNTS_ACTIFS` AS
SELECT
    e.id_emprunt,
    l.titre,
    CONCAT(ab.prenom, ' ', ab.nom) AS abonne,
    ab.email,
    e.date_emprunt,
    DATEDIFF(CURRENT_DATE, e.date_emprunt) AS jours_en_cours
FROM `EMPRUNT` e
JOIN `LIVRE`  l  ON l.id_livre  = e.id_livre
JOIN `ABONNE` ab ON ab.id_abonne = e.id_abonne
WHERE e.date_retour IS NULL
ORDER BY e.date_emprunt DESC;

-- Vue : historique complet des emprunts
CREATE OR REPLACE VIEW `VUE_HISTORIQUE_EMPRUNTS` AS
SELECT
    e.id_emprunt,
    l.titre,
    CONCAT(ab.prenom, ' ', ab.nom) AS abonne,
    ab.email,
    e.date_emprunt,
    e.date_retour,
    CASE WHEN e.date_retour IS NULL THEN 'Actif' ELSE 'Rendu' END AS statut,
    DATEDIFF(COALESCE(e.date_retour, CURRENT_DATE), e.date_emprunt) AS duree_jours
FROM `EMPRUNT` e
JOIN `LIVRE`  l  ON l.id_livre  = e.id_livre
JOIN `ABONNE` ab ON ab.id_abonne = e.id_abonne
ORDER BY e.date_emprunt DESC;

-- ============================================================
-- FONCTIONS
-- ============================================================

DELIMITER $$

-- Fonction : vérifier si un livre est disponible
CREATE FUNCTION IF NOT EXISTS `fn_livre_disponible`(p_id_livre INT)
RETURNS TINYINT(1)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_count INT;
    SELECT COUNT(*) INTO v_count
    FROM `EMPRUNT`
    WHERE id_livre = p_id_livre AND date_retour IS NULL;
    RETURN (v_count = 0);
END$$

-- Fonction : nombre d'emprunts actifs d'un abonné
CREATE FUNCTION IF NOT EXISTS `fn_emprunts_actifs_abonne`(p_id_abonne INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_count INT;
    SELECT COUNT(*) INTO v_count
    FROM `EMPRUNT`
    WHERE id_abonne = p_id_abonne AND date_retour IS NULL;
    RETURN v_count;
END$$

DELIMITER ;

-- ============================================================
-- TRIGGERS
-- ============================================================

DELIMITER $$

-- Trigger : empêcher l'emprunt d'un livre déjà emprunté
CREATE TRIGGER `trg_before_emprunt_insert`
BEFORE INSERT ON `EMPRUNT`
FOR EACH ROW
BEGIN
    IF fn_livre_disponible(NEW.id_livre) = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Ce livre est déjà emprunté et non disponible.';
    END IF;
    -- Vérifier doublon actif même abonné même livre
    IF EXISTS (
        SELECT 1 FROM `EMPRUNT`
        WHERE id_livre = NEW.id_livre
          AND id_abonne = NEW.id_abonne
          AND date_retour IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Cet abonné a déjà un emprunt actif pour ce livre.';
    END IF;
END$$

DELIMITER ;

-- ============================================================
-- DONNÉES DE TEST
-- ============================================================

INSERT INTO `AUTEUR` (nom, prenom, nationalite) VALUES
('Hugo',        'Victor',    'Française'),
('Camus',       'Albert',    'Française'),
('Dostoïevski', 'Fedor',     'Russe'),
('Orwell',      'George',    'Britannique'),
('Senghor',     'Léopold',   'Sénégalaise'),
('Diallo',      'Aminata',   'Sénégalaise');

INSERT INTO `LIVRE` (titre, annee_publication, id_auteur) VALUES
('Les Misérables',            1862, 1),
('Notre-Dame de Paris',       1831, 1),
('L''Étranger',               1942, 2),
('La Peste',                  1947, 2),
('Crime et Châtiment',        1866, 3),
('Les Frères Karamazov',      1880, 3),
('1984',                      1949, 4),
('La Ferme des animaux',      1945, 4),
('Chants d''Ombre',           1945, 5),
('Le Mandat',                 1966, 6);

INSERT INTO `ABONNE` (nom, prenom, email) VALUES
('Ndiaye',   'Fatou',    'fatou.ndiaye@univ.sn'),
('Diop',     'Moussa',   'moussa.diop@univ.sn'),
('Fall',     'Aïssatou', 'aissatou.fall@univ.sn'),
('Sow',      'Ibrahim',  'ibrahim.sow@univ.sn'),
('Mbaye',    'Rokhaya',  'rokhaya.mbaye@univ.sn');

INSERT INTO `EMPRUNT` (id_livre, id_abonne, date_emprunt, date_retour) VALUES
(1, 1, '2025-02-01', '2025-02-15'),
(3, 2, '2025-02-10', '2025-02-20'),
(7, 3, '2025-03-01', NULL),
(2, 4, '2025-03-05', NULL),
(5, 1, '2025-03-08', NULL);
