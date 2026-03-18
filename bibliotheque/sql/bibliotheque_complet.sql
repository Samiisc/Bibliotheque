-- ============================================================
-- PROJET : Système de Gestion de Bibliothèque Universitaire
-- Niveau  : Bachelor 3
-- SGBD    : MySQL / PostgreSQL (compatible)
-- ============================================================

-- ============================================================
-- PARTIE 1 : CRÉATION DE LA BASE DE DONNÉES
-- ============================================================

CREATE DATABASE IF NOT EXISTS bibliotheque
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bibliotheque;

-- ============================================================
-- PARTIE 2 : CRÉATION DES TABLES
-- ============================================================

-- Table AUTEUR
CREATE TABLE IF NOT EXISTS AUTEUR (
    id_auteur   INT          NOT NULL AUTO_INCREMENT,
    nom         VARCHAR(100) NOT NULL,
    prenom      VARCHAR(100) NOT NULL,
    nationalite VARCHAR(80)  NOT NULL,
    CONSTRAINT PK_AUTEUR PRIMARY KEY (id_auteur)
);

-- Table LIVRE
CREATE TABLE IF NOT EXISTS LIVRE (
    id_livre          INT          NOT NULL AUTO_INCREMENT,
    titre             VARCHAR(255) NOT NULL,
    annee_publication INT          NOT NULL,
    id_auteur         INT          NOT NULL,
    CONSTRAINT PK_LIVRE PRIMARY KEY (id_livre),
    CONSTRAINT FK_LIVRE_AUTEUR FOREIGN KEY (id_auteur) REFERENCES AUTEUR(id_auteur) ON DELETE CASCADE
);