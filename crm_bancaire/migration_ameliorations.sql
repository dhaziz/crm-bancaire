-- =====================================================================
-- MIGRATION : 4 nouvelles fonctionnalités
-- =====================================================================
-- À exécuter UNE SEULE FOIS sur la base existante `bd_bancaire`
-- (via phpMyAdmin -> onglet SQL -> coller tout ce fichier -> Exécuter,
-- ou en ligne de commande : mysql -u root bd_bancaire < migration_ameliorations.sql)
--
-- Contenu :
--   1) Verrouillage de compte après 5 échecs de connexion
--   2) Plafonds journaliers de dépôt/retrait configurables
--   3) Virements entre clients
--   4) Historique enrichi (aucune nouvelle table, juste des colonnes en plus
--      sur `transactions`, utilisée à la fois par le client et par
--      l'agent/admin)
-- =====================================================================

USE `bd_bancaire`;

-- -----------------------------------------------------------------------
-- 1) VERROUILLAGE APRÈS ÉCHECS DE CONNEXION
-- -----------------------------------------------------------------------
-- Une ligne par email ayant déjà tenté de se connecter. On ne distingue
-- pas client/agent/admin ici : le verrouillage se fait sur l'email tapé,
-- peu importe dans quelle table il sera finalement retrouvé.
CREATE TABLE IF NOT EXISTS tentatives_connexion (
    email VARCHAR(100) PRIMARY KEY,
    nombre_echecs INT NOT NULL DEFAULT 0,
    verrouille_jusqu_a DATETIME DEFAULT NULL,
    derniere_tentative DATETIME DEFAULT NULL
);

-- -----------------------------------------------------------------------
-- 2) PARAMÈTRES CONFIGURABLES (plafonds, règles de verrouillage)
-- -----------------------------------------------------------------------
-- Table générique "clé/valeur" : permet à l'Admin de modifier ces réglages
-- depuis l'interface, sans jamais toucher au code.
CREATE TABLE IF NOT EXISTS parametres (
    cle VARCHAR(50) PRIMARY KEY,
    valeur VARCHAR(255) NOT NULL
);

-- Valeurs par défaut (ne les insère que si elles n'existent pas déjà,
-- besh (pour) pouvoir relancer ce script sans écraser des valeurs déjà
-- modifiées par l'admin).
INSERT IGNORE INTO parametres (cle, valeur) VALUES
    ('plafond_depot_jour', '10000'),
    ('plafond_retrait_jour', '5000'),
    ('max_tentatives_login', '5'),
    ('duree_verrouillage_minutes', '15');

-- -----------------------------------------------------------------------
-- 3) VIREMENTS ENTRE CLIENTS
-- -----------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS virements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediteur_id INT NOT NULL,
    destinataire_id INT NOT NULL,
    montant DECIMAL(12,2) NOT NULL,
    date_virement DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (expediteur_id) REFERENCES client(id) ON DELETE CASCADE,
    FOREIGN KEY (destinataire_id) REFERENCES client(id) ON DELETE CASCADE
);

-- -----------------------------------------------------------------------
-- 4) HISTORIQUE ENRICHI : la table `transactions` doit pouvoir représenter
-- un virement (pas seulement dépôt/retrait), et savoir QUI est l'autre
-- partie du virement (besh (pour) afficher "Virement vers Karim Mansouri"
-- plutôt qu'une ligne anonyme).
-- -----------------------------------------------------------------------

-- On élargit la liste des types possibles :
ALTER TABLE transactions
    MODIFY COLUMN type ENUM('depot', 'retrait', 'virement_envoye', 'virement_recu') NOT NULL;

-- On ajoute une colonne optionnelle qui pointe vers l'AUTRE client
-- concerné, uniquement utile pour les lignes de type virement_* (NULL
-- pour un simple dépôt/retrait) :
ALTER TABLE transactions
    ADD COLUMN IF NOT EXISTS contrepartie_id INT NULL,
    ADD CONSTRAINT fk_transactions_contrepartie
        FOREIGN KEY (contrepartie_id) REFERENCES client(id) ON DELETE SET NULL;

-- =====================================================================
-- FIN DE LA MIGRATION
-- =====================================================================
