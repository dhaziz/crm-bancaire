<?php
// njibou les models li 7ajitna fihom (Reclamation, Carte, Client...)
require_once __DIR__ . '/../models/Reclamation.php';
require_once __DIR__ . '/../models/Carte.php';
require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Parametre.php';

/**

 * Hedhi el classe li fiha kol el 7ajat li AGENT wela ADMIN yenjmou
 * yamlouhom: yshoufou réclamations, ya5douhom, ya7louhom, yrafdouhom,
 * yfasa5ouhom, ydéblokaw carte.
 */
class AgentController
{
    // private = ye5dmou ken fi dakhel el classe hedhi biss
    private $reclamationModel;
    private $carteModel;
    private $clientModel;
    private $transactionModel;
    private $parametreModel;

    // variable nzidou fiha message erreur (solde manich kafi, plafond etc)
    private $derniereErreur = "";

    // function bech njibou el message erreur mta3 el variable ta3la
    public function getDerniereErreur()
    {
        return $this->derniereErreur;
    }

    public function __construct()
    {
        // na7iw el session ken mahyach mbadya
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // nchoufou role mta3 l user (agent wela admin)
        $userRole = $_SESSION['role'] ?? $_SESSION['user_type'] ?? '';

        // ken role mahouch agent wla admin -> barra, redirection l login
        if ($userRole !== 'agent' && $userRole !== 'admin') {
            header('Location: index.php?action=login');
            exit();
        }

        // n5aliw el models jahzin, bech nesta3mlouhom fi kol function
        $this->reclamationModel = new Reclamation();
        $this->carteModel = new Carte();
        $this->clientModel = new Client();
        $this->transactionModel = new Transaction();
        $this->parametreModel = new Parametre();
    }

    // yjib les clients kolhom (bech el agent ylagiel compte li 7ajitou)
    public function getAllClients()
    {
        return $this->clientModel->getAll();
    }

    // yjib client wa7ed b l'id mte3ou
    public function getClientById($clientId)
    {
        $clientId = intval($clientId);
        if ($clientId <= 0) return false;

        return $this->clientModel->findById($clientId);
    }

    /**
     * Depot fi compte mta3 client, ya3malha l'agent/admin bel isem mte3ou
     * (methlan client jeh y7ot flous fi guichet).
     * Fama plafond journalier bech ma yban9ch el limite.
     */
    public function effectuerDepotPourClient($clientId, $montant)
    {
        $clientId = intval($clientId);// besh nforcyhom en entier 
        $montant = floatval($montant);

        // nchoufou el id w el montant s7a7
        if ($clientId <= 0 || $montant <= 0) {
            $this->derniereErreur = "Client ou montant invalide.";// tal3 erreur rhw m yjysh
            return false;
        }

        // njibou solde actuel mta3 el client deja getteur ma5doum w yjyb 
        $soldeActuel = $this->clientModel->getSolde($clientId);
        if ($soldeActuel === false) {
            $this->derniereErreur = "Client introuvable.";
            return false;
        }

        // nchoufou el plafond w kadeh deja 7at el youm
        $plafond = (float) $this->parametreModel->get('plafond_depot_jour', 10000);
        $dejaAujourdhui = $this->transactionModel->getTotalDuJour($clientId, 'depot');

        if (($dejaAujourdhui + $montant) > $plafond) {
            $restant = max(0, $plafond - $dejaAujourdhui);
            $this->derniereErreur = "Plafond de dépôt journalier dépassé pour ce client (il reste "
                . number_format($restant, 2) . " TND disponibles aujourd'hui).";
            return false;
        }

        // kolshey ok -> nzidou el flous w n7otou trace fi transaction
        $nouveauSolde = $soldeActuel + $montant;

        $ok1 = $this->clientModel->updateSolde($clientId, $nouveauSolde);
        $ok2 = $this->transactionModel->create($clientId, $montant, 'depot');

        if (!($ok1 && $ok2)) {
            $this->derniereErreur = "Erreur technique, merci de réessayer.";
        }

        return $ok1 && $ok2;
    }

    /**
     * Retrait mn compte mta3 client, ya3malha l'agent/admin bel isem mte3ou.
     * Ken solde manich kafi -> refus. Fama tw plafond journalier.
     */
    public function effectuerRetraitPourClient($clientId, $montant)
    {
        $clientId = intval($clientId);
        $montant = floatval($montant);

        if ($clientId <= 0 || $montant <= 0) {
            $this->derniereErreur = "Client ou montant invalide.";
            return false;
        }

        $soldeActuel = $this->clientModel->getSolde($clientId);
        if ($soldeActuel === false) {
            $this->derniereErreur = "Client introuvable.";
            return false;
        }

        // ken el montant akbar mn solde -> m ynjmsh yejbed 
        if ($montant > $soldeActuel) {
            $this->derniereErreur = "Solde insuffisant.";
            return false;
        }

        $plafond = (float) $this->parametreModel->get('plafond_retrait_jour', 5000);
        $dejaAujourdhui = $this->transactionModel->getTotalDuJour($clientId, 'retrait');

        if (($dejaAujourdhui + $montant) > $plafond) {
            $restant = max(0, $plafond - $dejaAujourdhui);
            $this->derniereErreur = "Plafond de retrait journalier dépassé pour ce client (il reste "
                . number_format($restant, 2) . " TND disponibles aujourd'hui).";
            return false;
        }

        $nouveauSolde = $soldeActuel - $montant;

        $ok1 = $this->clientModel->updateSolde($clientId, $nouveauSolde);
        $ok2 = $this->transactionModel->create($clientId, $montant, 'retrait');

        if (!($ok1 && $ok2)) {
            $this->derniereErreur = "Erreur technique, merci de réessayer.";
        }

        return $ok1 && $ok2;
    }

    // yjib l'historique kol mta3 client wa7ed (depot, retrait, virement...)
    public function getHistoriqueClient($clientId)
    {
        $clientId = intval($clientId);
        if ($clientId <= 0) return [];

        return $this->transactionModel->getByClient($clientId);
    }

    // yjib les réclamations liste "en_attente" (yshoufhom kol agent, chkoun
    // ma ya5ouha lawla)
    public function getReclamationsEnAttente()
    {
        return $this->reclamationModel->getEnAttente();
    }

    // yjib les réclamations li ta3in el user connecté (agent wela admin)
    public function getMesReclamations()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            return []; // array vide bech el page ma takassrech
        }

        return $this->reclamationModel->getByAgent($userId);
    }

    /**
     * Yjib LES RÉCLAMATIONS KOLHOM, ken houma assignés wela le.
     * 3lech lezemna hedhi: ken l'admin ya7el réclamation direct bla ma
     * ya5edha agent, ma tnajemch tetrbet b agent_id (khater agent_id
     * yenjem yshir ken l agent, machi l admin). Fa thabet ma tbench fi
     * "Mes dossiers" mta3 7ata agent. Hedhi el function t3ati vue 3amma
     * bech kol agent yshouf kol chey, hata li 7alha l'admin.
     */
    public function getToutesReclamations()
    {
        return $this->reclamationModel->getAll();
    }

    // el agent/admin ya5ou réclamation (yebda ya5dem 3liha)
    public function prendreEnCharge($reclamationId)
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId || !$reclamationId) {
            return false;
        }

        return $this->reclamationModel->prendreEnCharge($reclamationId, $userId);
    }

    /**
     * Ya7ol réclamation (status = resolue).
     * $agentId optionnel: ken ma tejich, na5douha mn session automatique.
     */
    public function resoudre($reclamationId, $agentId = null)
    {
        if (!$reclamationId) return false;

        $agentId = $agentId ?? ($_SESSION['user_id'] ?? null);
        return $this->reclamationModel->changerStatut($reclamationId, 'resolue', $agentId);
    }

    // yrafed réclamation (methlan demande fake wela mahiyach s7i7a)
    public function rejeter($reclamationId, $agentId = null)
    {
        if (!$reclamationId) return false;

        $agentId = $agentId ?? ($_SESSION['user_id'] ?? null);
        return $this->reclamationModel->changerStatut($reclamationId, 'rejetee', $agentId);
    }

    // yfasa5 réclamation mn el base nih (delete total)
    public function supprimerReclamation($reclamationId)
    {
        if (!$reclamationId) return false;

        return $this->reclamationModel->delete($reclamationId);
    }

    // ydéblokaw carte mta3 client (methlan réclamation "carte bloquée" t7allet)
    public function debloquerCarte($carteId)
    {
        if (!$carteId) return false;

        return $this->carteModel->activer($carteId);
    }
}