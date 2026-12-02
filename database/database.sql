-- ============================================================
-- MOULDWA - Base de données (structure)
-- Auteur : Reda LAGZAR
-- Moteur : MySQL / MariaDB (XAMPP), InnoDB, utf8mb4
--
-- Ordre d'import :
--   1. database.sql       (ce fichier : crée la base et les tables)
--   2. donnees_test.sql   (données de test)
--
-- Règles de nommage (à respecter par tout le groupe) :
--   - français, snake_case
--   - clé primaire de chaque table : id_<table>  (ex : id_medicament)
--   - clé étrangère : même nom que la clé primaire référencée
--   - NE MODIFIER AUCUNE TABLE sans prévenir Reda
--
-- Versions : MariaDB 10.2+ ou MySQL 8.0.16+ (nécessaire pour les
-- contraintes CHECK). XAMPP récent convient.
--
-- ATTENTION : importer ce fichier SUPPRIME puis recrée la base
-- "mouldwa" (toutes les données sont perdues). Pratique pour repartir
-- de zéro, mais à ne pas faire sans prévenir les autres.
--
-- ATTENTION (côté PHP) : en mode SQL non strict (cas fréquent sous
-- XAMPP), un rôle invalide est enregistré comme texte vide au lieu de
-- produire une erreur. Le code PHP ne doit donc utiliser que les
-- valeurs exactes 'pharmacien' et 'admin'.
-- ============================================================

DROP DATABASE IF EXISTS mouldwa;
CREATE DATABASE mouldwa
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE mouldwa;

-- ------------------------------------------------------------
-- PHARMACIE : une pharmacie visible par les clients
-- ------------------------------------------------------------
CREATE TABLE pharmacie (
    id_pharmacie  INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL,
    ville         VARCHAR(60)  NOT NULL,
    adresse       VARCHAR(255) NOT NULL,
    telephone     VARCHAR(20),
    horaires      VARCHAR(100),                       -- ex : '09:00 - 21:00'
    garde         TINYINT(1)   NOT NULL DEFAULT 0,    -- 1 = pharmacie de garde
    statut        ENUM('active','inactive') NOT NULL DEFAULT 'active',
    date_creation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- UTILISATEUR : compte du personnel (pharmacien ou admin)
-- Les clients n'ont PAS de compte.
-- Un admin n'est lié à aucune pharmacie (id_pharmacie = NULL).
-- ------------------------------------------------------------
CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255) NOT NULL,             -- hash (password_hash), jamais en clair
    role           ENUM('pharmacien','admin') NOT NULL DEFAULT 'pharmacien',
    id_pharmacie   INT NULL,
    date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_utilisateur_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- MEDICAMENT : le catalogue (un médicament existe une seule fois)
-- ------------------------------------------------------------
CREATE TABLE medicament (
    id_medicament    INT AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(120) NOT NULL,           -- ex : Doliprane
    substance_active VARCHAR(120),                    -- ex : paracétamol
    categorie        VARCHAR(60)  NOT NULL,           -- ex : Antidouleur
    dosage           VARCHAR(30),                     -- ex : 1000 mg
    forme            VARCHAR(40),                     -- ex : Comprimé, Sirop
    laboratoire      VARCHAR(80),
    prix             DECIMAL(8,2) NOT NULL DEFAULT 0.00,   -- en DH
    ordonnance       TINYINT(1)   NOT NULL DEFAULT 0,      -- 1 = ordonnance requise
    description      TEXT,
    image            VARCHAR(255),
    UNIQUE KEY uq_medicament (nom, dosage, forme)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- STOCK : quantité d'un médicament dans UNE pharmacie
-- Une pharmacie ne peut pas avoir deux lignes pour le même médicament.
-- Statut calculé (pas stocké) :
--   quantite = 0                 -> Rupture
--   quantite <= seuil_alerte     -> Stock faible
--   sinon                        -> Disponible
-- ------------------------------------------------------------
CREATE TABLE stock (
    id_stock      INT AUTO_INCREMENT PRIMARY KEY,
    id_pharmacie  INT NOT NULL,
    id_medicament INT NOT NULL,
    quantite      INT NOT NULL DEFAULT 0,
    seuil_alerte  INT NOT NULL DEFAULT 5,
    date_maj      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_stock (id_pharmacie, id_medicament),
    CONSTRAINT ck_stock_quantite CHECK (quantite >= 0),
    CONSTRAINT ck_stock_seuil    CHECK (seuil_alerte >= 0),
    CONSTRAINT fk_stock_pharmacie
        FOREIGN KEY (id_pharmacie) REFERENCES pharmacie(id_pharmacie)
        ON DELETE CASCADE ON UPDATE CASCADE,
    -- Un médicament encore présent dans un stock ne peut pas être supprimé
    CONSTRAINT fk_stock_medicament
        FOREIGN KEY (id_medicament) REFERENCES medicament(id_medicament)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- DEMANDE : demande "Devenir pharmacien" (formulaire public)
-- Le demandeur choisit son mot de passe dans le formulaire, il est
-- stocké HACHÉ. À la validation (Zakaria) : création de la pharmacie
-- puis du compte utilisateur avec ce même hash.
-- ------------------------------------------------------------
CREATE TABLE demande (
    id_demande         INT AUTO_INCREMENT PRIMARY KEY,
    nom_pharmacie      VARCHAR(100) NOT NULL,
    ville              VARCHAR(60)  NOT NULL,
    adresse            VARCHAR(255) NOT NULL,
    telephone          VARCHAR(20),
    nom_responsable    VARCHAR(100) NOT NULL,
    email              VARCHAR(150) NOT NULL,
    mot_de_passe       VARCHAR(255) NOT NULL,         -- hash
    statut             ENUM('en_attente','acceptee','refusee') NOT NULL DEFAULT 'en_attente',
    date_demande       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_traitement    DATETIME NULL,
    id_pharmacie_creee INT NULL,                      -- remplie quand la demande est acceptée
    CONSTRAINT fk_demande_pharmacie
        FOREIGN KEY (id_pharmacie_creee) REFERENCES pharmacie(id_pharmacie)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Index utiles pour les recherches
-- ------------------------------------------------------------
CREATE INDEX idx_medicament_nom   ON medicament(nom);
CREATE INDEX idx_pharmacie_ville  ON pharmacie(ville);
CREATE INDEX idx_demande_statut   ON demande(statut);
