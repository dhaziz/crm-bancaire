<?php
require_once __DIR__ . '/../config/database.php';

/**

 * Table générique "clé -> valeur" (ex: 'plafond_depot_jour' -> '10000').
 * Objectif : que l'Admin puisse changer certaines règles métier
 * (plafonds, seuils de sécurité) DEPUIS L'INTERFACE, sans jamais avoir
 * besoin de modifier le code PHP ni de redéployer quoi que ce soit.
 */
class Parametre
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    /**
     * Récupère la valeur d'un paramètre. Si la clé n'existe pas encore en
     * base (ex: migration pas encore appliquée), on renvoie $defaut plutôt
     * que de planter -> le site continue de fonctionner avec une valeur
     * de secours raisonnable.
     */
    public function get($cle, $defaut = null)
    {
        $stmt = $this->pdo->prepare("SELECT valeur FROM parametres WHERE cle = ?");
        $stmt->execute([$cle]);
        $valeur = $stmt->fetchColumn();

        return ($valeur !== false) ? $valeur : $defaut;
    }

    /**
     * Met à jour (ou crée si besoin) un paramètre. Utilisé par la page
     * d'administration des réglages (views/admin/parametres.php).
     */
    public function set($cle, $valeur)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO parametres (cle, valeur) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valeur = ?"
        );
        return $stmt->execute([$cle, $valeur, $valeur]);
    }

    /**
     * Récupère TOUS les paramètres d'un coup (utile pour préremplir le
     * formulaire de réglages de l'admin, sous forme ['cle' => 'valeur']).
     */
    public function getAll()
    {
        $stmt = $this->pdo->query("SELECT cle, valeur FROM parametres");
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resultat = [];
        foreach ($lignes as $ligne) {
            $resultat[$ligne['cle']] = $ligne['valeur'];
        }
        return $resultat;
    }
}
