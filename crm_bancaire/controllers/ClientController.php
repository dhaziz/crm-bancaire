<?php
// njibou les models li 7ajitna fihom
require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../models/Carte.php';
require_once __DIR__ . '/../models/Reclamation.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/Parametre.php';

/**
 * =====================================================================
 * CLASSE ClientController
 * =====================================================================
 * Fiha kol el 7ajat li CLIENT connecti yenjem ya3malha fi l'espace
 * mte3ou: yshouf profil, solde, cartes, réclamations, ydeclari
 * réclamation jdida, w ya3mal virement l client ekher.
 */
class ClientController
{
    private $clientModel;
    private $carteModel;
    private $reclamationModel;
    private $transactionModel;
    private $parametreModel;

    // variable n7otou fiha message erreur precis (destinataire mafamech,
    // plafond dépassé...)
    private $derniereErreur = "";

    // function bech njibou el message erreur mta3 el variable ta3la
    public function getDerniereErreur()
    {
        return $this->derniereErreur;
    }

    // n7adhrou les models kolhom marra wa7da, bech nesta3mlouhom partout
    public function __construct()
    {
        $this->clientModel = new Client();
        $this->carteModel = new Carte();
        $this->reclamationModel = new Reclamation();
        $this->transactionModel = new Transaction();
        $this->parametreModel = new Parametre();
    }

    // yjib les infos mta3 el client connecti (nom, prenom, solde...)
    // ken session mafamech, narja3ou false bech el page ma takassrech
    public function getProfil()
    {
        $clientId = $_SESSION['user_id'] ?? null;
        if (!$clientId) return false;

        return $this->clientModel->findById($clientId);
    }

    // yjib solde mta3 el client connecti (0 ken fama mochkla, jamais erreur)
    public function getSolde()
    {
        $clientId = $_SESSION['user_id'] ?? null;
        if (!$clientId) return 0;

        return $this->clientModel->getSolde($clientId);
    }

    /**
     * yjib les cartes mta3 el client. $clientId optionnel: default
     * na5douha mn session (el client connecti), wla tnajem ta3tiha
     * b idek (mtl agent yshouf cartes mta3 client mou3ayan).
     */
    public function getCartes($clientId = null)
    {
        if ($clientId === null && isset($_SESSION['user_id'])) {
            $clientId = $_SESSION['user_id'];
        }

        if (!$clientId) {
            return [];
        }

        // nsayb el kol l model Carte, houwa ya3raf kifach yfattech fi base
        return $this->carteModel->getByClient($clientId);
    }

    // yjib l'historique mta3 réclamations mta3 el client connecti
    public function getMesReclamations()
    {
        $clientId = $_SESSION['user_id'] ?? null;
        if (!$clientId) return [];

        return $this->reclamationModel->getByClient($clientId);
    }

    public function declarerReclamation($type, $description, $capture = null)
    {
        $clientId = $_SESSION['user_id'] ?? null;

        // nchoufou el infos essentielles mawjoudin 9bal ma nkamlou
        // (bech ma tetsajjelch réclamation "vide" b lghalta)
        if (!$clientId || empty($description) || empty($type)) {
            return false;
        }

        return $this->reclamationModel->create($clientId, $type, $description, $capture);
    }

    public function effectuerVirement($cinDestinataire, $montant)
    {
        $expediteurId = $_SESSION['user_id'] ?? null;
        $montant = floatval($montant);
        $cinDestinataire = preg_replace('/\s+/', '', trim($cinDestinataire ?? ''));

        if (!$expediteurId || $montant <= 0 || $cinDestinataire === '') {
            $this->derniereErreur = "Merci de renseigner le CIN du destinataire et un montant valide.";
            return false;
        }

        // le CIN tunisien = exactement 8 chiffres
        if (!preg_match('/^[0-9]{8}$/', $cinDestinataire)) {
            $this->derniereErreur = "Le CIN doit contenir exactement 8 chiffres.";
            return false;
        }

        $destinataire = $this->clientModel->findByCin($cinDestinataire);

        if (!$destinataire) {
            $this->derniereErreur = "Aucun client trouvé avec ce CIN.";
            return false;
        }

        // ma tnajemch tabeath flous l rouhek   
        if ((int) $destinataire['id'] === (int) $expediteurId) {
            $this->derniereErreur = "Vous ne pouvez pas effectuer un virement vers votre propre compte.";
            return false;
        }

        $soldeExpediteur = $this->clientModel->getSolde($expediteurId);
        if ($montant > $soldeExpediteur) {
            $this->derniereErreur = "Solde insuffisant pour effectuer ce virement.";
            return false;
        }

        // el virement ye7seb kima retrait fi plafond journalier mta3
        // l'expéditeur (nafs el logique mta3 retrait normal)
        $plafondRetrait = (float) $this->parametreModel->get('plafond_retrait_jour', 5000);
        $dejaAujourdhui = $this->transactionModel->getTotalDuJour($expediteurId, 'retrait');
        if (($dejaAujourdhui + $montant) > $plafondRetrait) {
            $restant = max(0, $plafondRetrait - $dejaAujourdhui);
            $this->derniereErreur = "Plafond de retrait/virement journalier dépassé (il vous reste "
                . number_format($restant, 2) . " TND disponibles aujourd'hui).";
            return false;
        }

        // TRANSACTION SQL: najbdou connexion PDO el partagée (bel model
        // Client) bech ndoukhlou el zouj mises à jour + el zouj lignes
        // fi historique fi bloc wa7ed "wla el kol wla la 7aja"
        global $pdo;

        try {
            $pdo->beginTransaction();

            $nouveauSoldeExpediteur = $soldeExpediteur - $montant;
            $nouveauSoldeDestinataire = (float) $destinataire['solde'] + $montant;

            $this->clientModel->updateSolde($expediteurId, $nouveauSoldeExpediteur);
            $this->clientModel->updateSolde($destinataire['id'], $nouveauSoldeDestinataire);

            // trace fi `virements` (bech el admin ynajem ya3mal reporting)
            $stmtVirement = $pdo->prepare(
                "INSERT INTO virements (expediteur_id, destinataire_id, montant) VALUES (?, ?, ?)"
            );
            $stmtVirement->execute([$expediteurId, $destinataire['id'], $montant]);

            // zouj lignes fi `transactions` -> wa7da lel kol compte,
            // bech KOL WA7ED yshouf el operation fi l'historique mte3ou
            $this->transactionModel->create($expediteurId, $montant, 'virement_envoye', $destinataire['id']);
            $this->transactionModel->create($destinataire['id'], $montant, 'virement_recu', $expediteurId);

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            // ken chi 7aja fchlet fi wa7da mn les étapes ta3la, nrajaou
            // el kol lwara (rollBack): 7atta compte ma ye5rejch b solde
            // ghalat 9bal el akhor
            $pdo->rollBack();
            error_log('Erreur lors du virement : ' . $e->getMessage());
            $this->derniereErreur = "Erreur technique lors du virement, merci de réessayer.";
            return false;
        }
    }

    // yjib l'historique mta3 depot/retrait/virement mta3 el client connecti
    // (juste consultation, el client ma yenjemch ya3mal depot/retrait
    // wa7dou, ken yshoufhom fi historique mte3ou)
    public function getTransactions()
    {
        $clientId = $_SESSION['user_id'] ?? null;
        if (!$clientId) return [];

        return $this->transactionModel->getByClient($clientId);
    }
}
