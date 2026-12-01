<?php
require_once __DIR__ . '/../config/database.php';

// classe Admin, hedhi el classe li tetkalem m3a table admin fi base
// fama biss chi compte wa7ed wla zouz admin fi projet, howa "Directeur"
// li yshouf kol chey (clients, agents, réclamations)
/**$pdo est l'objet de connexion à la base de données, créé une seule fois quelque part
 * (probablement dans config/database.php) comme variable globale. */
class Admin
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    // bech ya connecti, nfatchou l'admin b l'email mte3ou (kif Client w Agent)
    public function findByEmail($email)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // njibou admin b l'id mte3ou
    public function findById($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM admin WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // na3malou admin jdid. password lazmou ye5rej hashé b password_hash(),
    // ma nheto ch clair fi base 7atta ken darouri (sécurité)
    public function create($nom, $prenom, $email, $motDePasse)
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            "INSERT INTO admin (nom, prenom, email, mot_de_passe) VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$nom, $prenom, $email, $hash]);
    }

    // statistiques li tban fi ras dashboard admin (3adad clients, agents,
    // réclamations...). hna nesta3mlou query() ki mafama ken "?" nemlaouh,
    // ma7tejinch prepare()
    public function getStats()
    {
        $stats = [];
        $stats['total_clients'] = $this->pdo->query("SELECT COUNT(*) FROM client")->fetchColumn();
        $stats['total_agents'] = $this->pdo->query("SELECT COUNT(*) FROM agent")->fetchColumn();
        $stats['total_reclamations'] = $this->pdo->query("SELECT COUNT(*) FROM reclamations")->fetchColumn();
        $stats['reclamations_en_attente'] = $this->pdo->query(
            "SELECT COUNT(*) FROM reclamations WHERE statut = 'en_attente'"
        )->fetchColumn();
        return $stats;
    }
}