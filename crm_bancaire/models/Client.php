<?php
// On importe la connexion à la base de données ($pdo) définie dans ce fichier.
require_once __DIR__ . '/../config/database.php';

/**
 * Un "modèle" (model) fi (dans) le schéma MVC, c'est la classe qui parle
 * DIRECTEMENT à la base de données pour tout ce qui concerne les clients :
 * chercher un client, en créer un, changer son solde, etc.
 * Les contrôleurs (controllers) et les vues (views) ne doivent JAMAIS
 * écrire de SQL directement : ils passent toujours par ce modèle.

 */
class Client
{
    // $pdo = objet PHP qui sait exécuter des requêtes SQL en toute sécurité
    // (via des requêtes préparées). "private" = accessible seulement dans cette classe.
    private $pdo;

    // Le constructeur s'exécute automatiquement à chaque "new Client()"
    public function __construct()
    {
        // global $pdo récupère la connexion créée dans config/database.php
        global $pdo;
        $this->pdo = $pdo;
    }

    /**
     * AJOUT : recherche un client destinataire pour un **virement**, par
     * email OU par numéro de carte (16 chiffres). Pratique : le client qui
     * fait le virement peut taper l'un ou l'autre, sans avoir à deviner
     * lequel le système attend.
     */
    public function findByEmailOuCarte($identifiant)
    {
        $identifiant = trim($identifiant);
        $identifiantCarte = str_replace(' ', '', $identifiant); // au cas où la carte est tapée avec des espaces

        $stmt = $this->pdo->prepare(
            "SELECT * FROM client WHERE email = ? OR num_carte = ?"
        );
        $stmt->execute([$identifiant, $identifiantCarte]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * AJOUT : recherche un client destinataire par son CIN (8 chiffres).
     * Utilisé par le virement : le destinataire est identifié par son CIN.
     */
    public function findByCin($cin)
    {
        $cin = preg_replace('/\s+/', '', trim($cin));
        $stmt = $this->pdo->prepare("SELECT * FROM client WHERE cin = ?");
        $stmt->execute([$cin]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Cherche un client par son email (utilisé pendant la connexion / login).
     *
     * "prepare()" + "?" = requête préparée : besh (pour) empêcher l'injection
     * SQL. On ne colle JAMAIS la valeur de $email directement dans le texte
     * de la requête (ça, c'était dangereux) ; ici PDO s'occupe de l'insérer
     * de façon sécurisée à la place du "?".
     */
    public function findByEmail($email)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM client WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC); 
    }// renvoie une seule ligne sous forme de tableau associatif (['id'=>1, 'nom'=>'Ali', ...])
     // ou "false" si aucun client trouvé (email inconnu)0

    /**
     * Cherche un client par son id (utilisé quand on connaît déjà son numéro,
     * ex : $_SESSION['user_id'] après une connexion réussie).
     */
    public function findById($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM client WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère UNIQUEMENT le solde du compte (plus rapide que tout récupérer
     * si on a besoin que d'un seul chiffre, kifma (comme) pour afficher "Mon solde").
     */
    public function getSolde($id)
    {
        $stmt = $this->pdo->prepare("SELECT solde FROM client WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn(); // fetchColumn() renvoie directement la valeur (pas un tableau), vu qu'on veut qu'une seule colonne
    }

    public function create($nom, $prenom, $email, $motDePasse, $solde = 0)
    {
        $hash = password_hash($motDePasse, PASSWORD_DEFAULT); // yaani (c'est-à-dire) : on transforme le mot de passe en hash sécurisé
        $stmt = $this->pdo->prepare(
            "INSERT INTO client (nom, prenom, email, mot_de_passe, solde) VALUES (?, ?, ?, ?, ?)"
        );
        // execute() reçoit les valeurs dans le MÊME ORDRE que les "?" ci-dessus
        return $stmt->execute([$nom, $prenom, $email, $hash, $solde]);
    }

    /**
     * Met à jour le solde du compte (par exemple après un virement).
     */
    public function updateSolde($id, $nouveauSolde)
    {
        $stmt = $this->pdo->prepare("UPDATE client SET solde = ? WHERE id = ?");
        return $stmt->execute([$nouveauSolde, $id]);
    }

    /**
     * ⭐ AJOUT : liste tous les clients (id, nom, prénom, email, solde).
     * Utilisé par l'agent/admin pour retrouver un client et effectuer un
     * dépôt ou un retrait en son nom (ex: opération faite au guichet).
     */
    public function getAll()
{
    $stmt = $this->pdo->query(
        "SELECT id, nom, prenom, email, solde FROM client ORDER BY nom ASC, prenom ASC"
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

    /**
     * ⭐ AJOUT (dashboard analytique admin) : les clients avec le plus gros
     * solde, du plus riche au moins riche. Utilisé pour le classement
     * "Top clients" dans la page d'analytique.
     */
    public function getTopClients($limite = 10)
    {
        // On force $limite en entier avant de l'insérer dans la requête :
        // "LIMIT" ne peut PAS être un paramètre "?" préparé en MySQL (limitation
        // technique de PDO), donc on doit le coller directement dans le texte
        // SQL. intval() garantit que c'est bien un nombre, jamais du texte
        // qui pourrait ouvrir la porte à une injection SQL.
        $limite = intval($limite);

        $stmt = $this->pdo->query(
            "SELECT id, nom, prenom, email, solde FROM client ORDER BY solde DESC LIMIT $limite"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * ⭐ AJOUT (dashboard analytique admin) : nombre de NOUVEAUX clients
     * inscrits, regroupés par mois (ex: "2026-01" => 8 nouveaux clients).
     * Se base sur date_creation (renseignée automatiquement à l'inscription).
     */
    public function getNouveauxClientsParMois($nombreDeMois = 12)
    {
        $stmt = $this->pdo->prepare(
            "SELECT 
                DATE_FORMAT(date_creation, '%Y-%m') AS mois,
                COUNT(*) AS nombre_nouveaux_clients
             FROM client
             WHERE date_creation >= DATE_SUB(NOW(), INTERVAL ? MONTH)
             GROUP BY mois
             ORDER BY mois ASC"
        );
        $stmt->execute([$nombreDeMois]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
