<?php
// Inclusion des modèles nécessaires pour les requêtes BDD et la sécurité
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../models/Agent.php';
require_once __DIR__ . '/../models/Reclamation.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/AuthController.php';

/**

 * Gère les actions réservées au Directeur (Admin) : statistiques
 * globales, gestion des agents (ajout/suppression), supervision de
 * toutes les réclamations. C'est un rôle "au-dessus" de l'agent : il peut
 * faire tout ce qu'un agent fait (via AgentController, voir le dashboard
 * admin) + ces tâches en plus, réservées à lui seul.
 * 
 */
class AdminController
{
    private $adminModel;
    private $agentModel;
    private $reclamationModel;
    private $clientModel;
    private $transactionModel;

    /**
     *  AJOUT : message d'erreur précis après un ajouterAgent() qui a
     * échoué (ex: email déjà utilisé). La vue lit cette valeur juste
     * après avoir appelé ajouterAgent() pour savoir quel message montrer.
     */
    private $derniereErreur = "";

    public function getDerniereErreur()
    {
        return $this->derniereErreur;
    }

    public function __construct()
    {
        // 1. Démarrage de la session si elle n'est pas encore active
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // 2. SÉCURITÉ : Vérification que l'utilisateur est bien connecté EN
        // TANT QU'ADMIN (pas juste connecté, mais avec le bon rôle précis).
        // Si ce n'est pas le cas, verifierRole() bloque tout de suite l'accès
        // (voir AuthController.php pour le détail).
        AuthController::verifierRole('admin');

        // 3. Initialisation des modèles BDD, réutilisés dans toutes les
        // méthodes de cette classe via $this->
        $this->adminModel = new Admin();
        $this->agentModel = new Agent();
        $this->reclamationModel = new Reclamation();
        $this->clientModel = new Client();
        $this->transactionModel = new Transaction();
    }

    /**
     * Récupère les statistiques globales pour le tableau de bord
     * (Nombre de clients, agents, réclamations totales et en attente).
     */
    public function getStats()
    {
        return $this->adminModel->getStats();
    }

    /**
     * Récupère la liste de tous les agents enregistrés dans la BDD
     * (utilisé dans la page "Gérer les agents", views/admin/utilisateurs.php).
     */
    public function getAgents()
    {
        return $this->agentModel->getAll();
    }

    /**
     * Permet à l'Admin d'ajouter un nouvel agent de support dans l'équipe.
     *
     * Validation basique : on vérifie que les champs essentiels ne sont
     * pas vides AVANT d'essayer de créer l'agent (évite d'enregistrer un
     * agent "fantôme" sans nom ni email par erreur).
     * Le hachage du mot de passe se fait DANS Agent::create(), pas ici :
     * ce contrôleur n'a pas à se soucier des détails de sécurité bas niveau,
     * c'est le rôle du modèle.
     */
    /**PHP exécute d'abord trim($nom) (nettoie les espaces),
     puis vérifie avec empty() si le résultat nettoyé est vide */
    public function ajouterAgent($nom, $prenom, $email, $motDePasse)
    {
        if (empty(trim($nom)) || empty(trim($email)) || empty(trim($motDePasse))) {
            $this->derniereErreur = "Merci de remplir tous les champs obligatoires.";
            return false;
        }

        // ⭐ AJOUT : on vérifie D'ABORD si un agent existe déjà avec cet
        // email, AVANT d'essayer l'INSERT. Sans ça, l'erreur venait
        // silencieusement de la base (contrainte UNIQUE) et donnait un
        // message générique impossible à distinguer d'une autre erreur.
        if ($this->agentModel->findByEmail(trim($email))) {
            $this->derniereErreur = "Cet email existe déjà. Merci d'en choisir un autre.";
            return false;
        }

        $succes = $this->agentModel->create($nom, $prenom, $email, $motDePasse);
        if (!$succes) {
            $this->derniereErreur = "Erreur technique lors de la création de l'agent, merci de réessayer.";
        }

        return $succes;
    }

    /**
     * Permet à l'Admin de désactiver un agent (remplace l'ancienne
     * suppression définitive). L'agent ne peut plus se connecter, mais
     * il reste dans la base : toutes les réclamations qu'il a déjà
     * traitées restent correctement attribuées à lui dans l'historique,
     * au lieu d'être détachées (agent_id = NULL) comme avant.
     * intval() = on force la conversion en nombre entier, besh (pour) éviter
     * qu'une valeur bizarre (texte, négatif...) ne passe par erreur.
     */
    public function supprimerAgent($agentId)
    {
        $agentId = intval($agentId);
        if ($agentId <= 0) {
            return false; // un id de 0 ou négatif ne peut jamais être valide
        }

        return $this->agentModel->desactiver($agentId);
    }

    /**
     * Permet à l'Admin de réactiver un agent précédemment désactivé
     * (ex : désactivé par erreur, ou qui revient dans l'équipe).
     */
    public function reactiverAgent($agentId)
    {
        $agentId = intval($agentId);
        if ($agentId <= 0) {
            return false;
        }

        return $this->agentModel->reactiver($agentId);
    }

    /**
     * Vue globale de toutes les réclamations (n'importe quel statut, n'importe
     * quel agent assigné ou pas). Permet au Directeur de superviser
     * l'ensemble des tickets et leurs statuts en un coup d'œil.
     */
    public function getToutesReclamations()
    {
        return $this->reclamationModel->getAll();
    }

    /**
     *  AJOUT : Dashboard analytique — les meilleurs clients (par solde)
     */

    /**la comparaison ne se fait pas en PHP, elle se fait dans MySQL, directement dans la requête SQL */
    public function getTopClients($limite = 10)//top10 clients qu'ils ont les grands solde
    {
        return $this->clientModel->getTopClients($limite);
    }

    /**
     *  AJOUT : Dashboard analytique — nombre de nouveaux clients par mois
     */
    public function getNouveauxClientsParMois($nombreDeMois = 12)
    {
        return $this->clientModel->getNouveauxClientsParMois($nombreDeMois);
    }

    /**
     *  AJOUT : Dashboard analytique — volume de dépôts/retraits par mois
     */
    public function getStatsTransactionsParMois($nombreDeMois = 12)
    {
        return $this->transactionModel->getStatsParMois($nombreDeMois);
    }
}