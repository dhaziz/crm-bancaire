CREATE DATABASE IF NOT EXISTS `bd_bancaire`;
USE `bd_bancaire`;

-- Table Client (contient directement le solde)
CREATE TABLE client (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    cin CHAR(8) UNIQUE NULL,              -- AJOUT : CIN (8 chiffres), sert à identifier le destinataire d'un virement
    mot_de_passe VARCHAR(255) NOT NULL,   -- toujours un hash (password_hash), jamais en clair
    num_carte VARCHAR(20) UNIQUE NOT NULL, -- AJOUT : utilisé à l'inscription (register.php)
    solde DECIMAL(12,2) NOT NULL DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table Agent (id unique auto-généré)
CREATE TABLE agent (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,   -- toujours un hash (password_hash), jamais en clair
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table Admin
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL    -- toujours un hash (password_hash), jamais en clair
);

-- Table Cartes (liée au client)
CREATE TABLE cartes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    numero_carte VARCHAR(20) NOT NULL,
    statut ENUM('active', 'bloquee', 'expiree') DEFAULT 'active',
    FOREIGN KEY (client_id) REFERENCES client(id) ON DELETE CASCADE
);

-- Table Reclamations (lien vers client et agent)
CREATE TABLE reclamations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    agent_id INT DEFAULT NULL,
    type ENUM('carte_bloquee', 'virement_echoue', 'debit_erronne', 'autre') NOT NULL,
    description TEXT NOT NULL,
    capture VARCHAR(255) DEFAULT NULL,     -- AJOUT : nom du fichier de la pièce jointe (photo/capture)
    statut ENUM('en_attente', 'en_cours', 'resolue', 'rejetee') DEFAULT 'en_attente',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_resolution DATETIME DEFAULT NULL,
    FOREIGN KEY (client_id) REFERENCES client(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES agent(id) ON DELETE SET NULL
);

-- Table Transactions (AJOUT : historique des dépôts/retraits, utilisé pour
-- le dashboard analytique admin : évolution du nombre de clients et du
-- volume d'argent mois par mois).
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    montant DECIMAL(12,2) NOT NULL,          -- toujours positif ; le "type" ci-dessous dit si c'est +/-
    type ENUM('depot', 'retrait') NOT NULL,
    date_transaction DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES client(id) ON DELETE CASCADE
);
