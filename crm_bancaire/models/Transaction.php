<?php
require_once __DIR__ . '/../config/database.php';

/**

 * Gère la table `transactions` : chaque dépôt ou retrait effectué par un
 * client y laisse une trace, avec la date exacte. C'est cet historique
 * qui permet ensuite de calculer des statistiques par mois (yaani : sans
 * cette table, on ne connaît que le solde ACTUEL, impossible de savoir
 * combien d'argent est passé chaque mois).
 */
class Transaction
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    /**
     * Enregistre une nouvelle transaction (dépôt, retrait, ou l'une des 2
     * moitiés d'un virement).
     * $montant est toujours stocké POSITIF ; c'est $type qui dit si ça
     * augmente ou diminue le solde.
     *
     *  AJOUT : $contrepartieId (optionnel, NULL par défaut) = l'id de
     * l'AUTRE client concerné, uniquement rempli pour les virements
     * ('virement_envoye' / 'virement_recu'). Reste à NULL pour un simple
     * dépôt/retrait -> 100% rétrocompatible avec le code existant qui
     * appelle create() avec seulement 3 arguments.
     */
    public function create($clientId, $montant, $type, $contrepartieId = null)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO transactions (client_id, montant, type, contrepartie_id) VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$clientId, $montant, $type, $contrepartieId]);
    }

    /**
     *  AJOUT : total déjà déposé OU retiré AUJOURD'HUI par un client
     * donné (utilisé pour appliquer le plafond journalier configurable).
     * DATE(date_transaction) = CURDATE() -> ne garde que les lignes du
     * jour même, peu importe l'heure exacte.
     *
     * NOTE : un virement envoyé compte comme un "retrait" pour le plafond
     * du client qui l'envoie (l'argent sort réellement de son compte),
     * donc on inclut 'virement_envoye' dans le total quand $type='retrait'
     * ci-dessous.
     */
    public function getTotalDuJour($clientId, $type)
    {
        if ($type === 'retrait') {
            // Un retrait classique OU un virement envoyé comptent tous les
            // deux comme de l'argent qui QUITTE le compte aujourd'hui.
            $stmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(montant), 0) FROM transactions
                 WHERE client_id = ?
                   AND type IN ('retrait', 'virement_envoye')
                   AND DATE(date_transaction) = CURDATE()"
            );
            $stmt->execute([$clientId]);
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(montant), 0) FROM transactions
                 WHERE client_id = ? AND type = 'depot'
                   AND DATE(date_transaction) = CURDATE()"
            );
            $stmt->execute([$clientId]);
        }

        return (float) $stmt->fetchColumn();
    }

    /**
     * Historique des transactions d'un client précis (utilisé dans son
     * espace personnel "Mes opérations", ET par l'agent/admin pour
     * consulter l'historique de n'importe quel compte).
     *
     * AJOUT : LEFT JOIN sur `client` pour récupérer le nom/prénom de la
     * CONTREPARTIE quand la ligne est un virement (permet d'afficher
     * "Virement vers Karim Mansouri" au lieu d'un simple montant anonyme).
     * LEFT JOIN (et pas INNER JOIN) : une ligne de dépôt/retrait normale
     * n'a pas de contrepartie_id (NULL), elle doit quand même apparaître.
     */
    public function getByClient($clientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT t.*, c2.nom AS contrepartie_nom, c2.prenom AS contrepartie_prenom
             FROM transactions t
             LEFT JOIN client c2 ON t.contrepartie_id = c2.id
             WHERE t.client_id = ?
             ORDER BY t.date_transaction DESC"
        );
        $stmt->execute([$clientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     *  CŒUR DU DASHBOARD ANALYTIQUE : calcule, pour chaque mois, le
     * volume total déposé et retiré.
     *
     * DATE_FORMAT(date_transaction, '%Y-%m') = transforme une date complète
     * (ex: "2026-03-14 10:22:00") en juste "2026-03", besh (pour) pouvoir
     * regrouper (GROUP BY) toutes les transactions du même mois ensemble,
     * peu importe le jour exact.
     *
     * SUM(CASE WHEN type = 'depot' THEN montant ELSE 0 END) = astuce SQL
     * classique : on additionne le montant SEULEMENT si c'est un dépôt
     * (sinon on ajoute 0, qui ne change rien à la somme). Pareil pour les
     * retraits juste après. Ça permet d'avoir les 2 totaux (dépôts / retraits)
     * en une seule requête au lieu de 2 requêtes séparées.
     */
    public function getStatsParMois($nombreDeMois = 12)
    {
        $stmt = $this->pdo->prepare(
            "SELECT 
                DATE_FORMAT(date_transaction, '%Y-%m') AS mois,
                SUM(CASE WHEN type = 'depot' THEN montant ELSE 0 END) AS total_depots,
                SUM(CASE WHEN type = 'retrait' THEN montant ELSE 0 END) AS total_retraits,
                COUNT(*) AS nombre_transactions
             FROM transactions
             WHERE date_transaction >= DATE_SUB(NOW(), INTERVAL ? MONTH)
             GROUP BY mois
             ORDER BY mois ASC"
        );
        $stmt->execute([$nombreDeMois]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
