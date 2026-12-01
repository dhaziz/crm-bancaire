<?php
require_once __DIR__ . '/../config/database.php';

// classe Carte, tetkalem m3a table `cartes`. kol carte 3andha client_id
// w statut ('active' wla 'bloquee'). hedhi nesta3mlouha ki client y9ol
// "cartiti bloquée" w agent ydéblokiha 
class Carte
{
    private $pdo;

    public function __construct()
    {
        // njibou connexion PDO li deja mawjouda (config/database.php)
        global $pdo;
        $this->pdo = $pdo;
    }

    // njibou LES CARTES kolhom mta3 client (actives w bloquées ),
    // nesta3mlouha bech na3rdou lista cartes fi l'espace mta3 client
    public function getByClient($clientId)
    {
        if (!$clientId || !$this->pdo) {
            return []; // array vide ken fama mochkla, bech page ma takassrech
        }

        $stmt = $this->pdo->prepare("SELECT * FROM cartes WHERE client_id = ?");
        $stmt->execute([$clientId]);
        $cartes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // RÉPARATION AUTOMATIQUE : un client inscrit avant la correction a
        // son numéro dans client.num_carte mais aucune ligne dans `cartes`.
        // Dans ce cas on crée la ligne manquante, puis on relit.
        if (empty($cartes)) {
            $stmtNum = $this->pdo->prepare("SELECT num_carte FROM client WHERE id = ?");
            $stmtNum->execute([$clientId]);
            $numCarte = $stmtNum->fetchColumn();

            if ($numCarte) {
                $this->create($clientId, $numCarte);
                $stmt->execute([$clientId]);
                $cartes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        return $cartes;
    }

    // njibou ken les cartes ACTIVES mta3 client (li yenjem yesta3melhom
    // normalement). "OR statut IS NULL" bech ken chi carte 9dima
    // ma3andhach statut, na3tabrouha active b default
    public function getActivesByClient($clientId)
    {
        if (!$clientId || !$this->pdo) {
            return [];
        }

        $stmt = $this->pdo->prepare("SELECT * FROM cartes WHERE client_id = ? AND (statut = 'active' OR statut IS NULL)");
        $stmt->execute([$clientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // njibou carte wa7da b l'id mte3ha (mtl ki agent ya7el réclamation
    // mrabta b carte mou3ayna)
    public function getById($carteId)
    {
        if (!$this->pdo) return false;

        $stmt = $this->pdo->prepare("SELECT * FROM cartes WHERE id = ?");
        $stmt->execute([$carteId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // nzidou carte jdida l client. statut yet7at 'active' direct toul jwha behy famesh aleh 
    public function create($clientId, $numeroCarte)
    {
        if (!$this->pdo) return false;

        $stmt = $this->pdo->prepare(
            "INSERT INTO cartes (client_id, numero_carte, statut) VALUES (?, ?, 'active')"
        );
        return $stmt->execute([$clientId, $numeroCarte]);
    }

    // nbloukiw carte mt3 client nest3mlouha fy reclamation 
    public function bloquer($carteId)
    {
        if (!$this->pdo) return false;

        $stmt = $this->pdo->prepare("UPDATE cartes SET statut = 'bloquee' WHERE id = ?");
        return $stmt->execute([$carteId]);
    }

    // ndéblokaw carte. nesta3milha mtl agent ki réclamation "carte
    // bloquée" t7allet
    public function activer($carteId)
    {
        if (!$this->pdo) return false;

        $stmt = $this->pdo->prepare("UPDATE cartes SET statut = 'active' WHERE id = ?");
        return $stmt->execute([$carteId]);
    }
}