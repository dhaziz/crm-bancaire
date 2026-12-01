<?php
require_once __DIR__ . '/../config/database.php';

/**
 * =====================================================================
 * CLASSE Agent (modèle)
 * =====================================================================
 * Gère tout ce qui touche à la table `agent` : chercher un agent (pour
 * la connexion), lister les agents, en créer un, le désactiver/réactiver.
 */
class Agent
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    /**
     * Cherche un agent par son email (utilisé pour la connexion / login).
     * Renvoie le tableau complet de la ligne trouvée, ou "false" si personne
     * dans la table `agent` n'a cet email.
     */
    public function findByEmail($email)
    {
        if (!$this->pdo) return false; // sécurité : si jamais la connexion a échoué

        $query = "SELECT * FROM agent WHERE email = :email LIMIT 1";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère la liste de TOUS les agents (actifs et désactivés), utilisé
     * dans la page admin "Gérer les agents". On renvoie aussi `actif`
     * maintenant, besh (pour) que la vue puisse afficher le statut de
     * chacun et proposer le bon bouton (Désactiver / Réactiver).
     * On ne récupère toujours PAS mot_de_passe ici (donnée sensible qu'on
     * n'a pas besoin d'exposer juste pour afficher une liste).
     */
    public function getAll()
    {
        if (!$this->pdo) return [];

        $query = "SELECT id, nom, prenom, email, actif FROM agent ORDER BY actif DESC, nom ASC";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crée un nouvel agent (utilisé par l'admin depuis "Ajouter un agent").
     * `actif` n'est pas précisé ici : la colonne a DEFAULT 1 en base, donc
     * un agent fraîchement créé est actif automatiquement.
     */
    public function create($nom, $prenom, $email, $motDePasse)
    {
        if (!$this->pdo) return false;

        $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $query = "INSERT INTO agent (nom, prenom, email, mot_de_passe) VALUES (:nom, :prenom, :email, :mot_de_passe)";
        $stmt = $this->pdo->prepare($query);

        return $stmt->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':email' => $email,
            ':mot_de_passe' => $hash // on enregistre le HASH, jamais le mot de passe brut
        ]);
    }

    /**
     * Désactive un agent (remplace l'ancienne suppression).
     * L'agent ne pourra plus se connecter (voir AuthController::login,
     * qui doit maintenant vérifier `actif`), mais toutes ses réclamations
     * passées restent correctement attribuées à lui : on ne touche à
     * RIEN dans la table `reclamations`.
     */
    public function desactiver($agentId)
    {
        if (!$this->pdo) return false;

        $stmt = $this->pdo->prepare("UPDATE agent SET actif = 0 WHERE id = :id");
        return $stmt->execute([':id' => $agentId]);
    }

    /**
     * Réactive un agent désactivé par erreur (ou qui revient dans
     * l'équipe). Symétrique de desactiver().
     */
    public function reactiver($agentId)
    {
        if (!$this->pdo) return false;

        $stmt = $this->pdo->prepare("UPDATE agent SET actif = 1 WHERE id = :id");
        return $stmt->execute([':id' => $agentId]);
    }
}