-- =====================================================================
-- MIGRATION : CIN client + synchronisation des cartes
-- A exécuter UNE SEULE FOIS sur la base `bd_bancaire` (phpMyAdmin -> SQL)
-- =====================================================================
USE `bd_bancaire`;

-- 1) Colonne CIN (8 chiffres, unique). NULL autorisé pour les anciens
--    clients : un client sans CIN ne peut pas recevoir de virement tant
--    que son CIN n'est pas renseigné.
ALTER TABLE client
    ADD COLUMN IF NOT EXISTS cin CHAR(8) NULL UNIQUE AFTER email;

-- 2) Les clients déjà inscrits ont un `num_carte` dans la table `client`
--    mais AUCUNE ligne dans `cartes` -> d'où "Aucune carte enregistrée".
--    On crée les lignes manquantes.
INSERT INTO cartes (client_id, numero_carte, statut)
SELECT c.id, c.num_carte, 'active'
FROM client c
WHERE c.num_carte IS NOT NULL AND c.num_carte <> ''
  AND NOT EXISTS (SELECT 1 FROM cartes ca WHERE ca.client_id = c.id);

-- 3) Pour renseigner le CIN d'un ancien client (exemple) :
-- UPDATE client SET cin = '12345678' WHERE email = 'karim@email.com';
