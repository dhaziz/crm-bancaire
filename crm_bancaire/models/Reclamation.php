<?php
require_once __DIR__ . '/../config/database.php';

/**
 * C'est le modèle le plus important : il gère tout le cycle de vie d'une
 * réclamation, du moment où le client la déclare jusqu'à sa résolution
 * (ou son rejet) par un agent ou l'admin.
 */
class Reclamation
{
    private $pdo;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
    }

    /**
     * CLIENT : déclarer une nouvelle réclamation.
     * $capture = nom du fichier de la photo/pièce jointe (optionnel, peut être null).
     *
     * ⚠️ NOTE : la colonne s'appelait "photo" avant, mais toutes les vues
     * (dashboard agent, dashboard admin) lisent "$r['capture']". Les deux noms
     * ne correspondaient pas au même endroit du code -> la pièce jointe ne
     * s'affichait jamais. On a uniformisé sur "capture" partout dans le projet.
     */
    public function create($clientId, $type, $description, $capture = null)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO reclamations (client_id, type, description, capture) VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$clientId, $type, $description, $capture]);
    }

    /**
     * CLIENT : voir ses propres réclamations (historique personnel).
     * ORDER BY date_creation DESC = les plus récentes en premier.
     */
    public function getByClient($clientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM reclamations WHERE client_id = ? ORDER BY date_creation DESC"
        );
        $stmt->execute([$clientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * AGENT / ADMIN : voir toutes les réclamations "en_attente" (le pool
     * commun, pas encore prises en charge par personne).
     * JOIN client = on récupère en même temps le nom/prénom du client
     * (pour ne pas avoir à faire une 2ème requête juste pour ça).
     */
    public function getEnAttente()
    {
        $stmt = $this->pdo->query(
            "SELECT r.*, c.nom, c.prenom FROM reclamations r
             JOIN client c ON r.client_id = c.id
             WHERE r.statut = 'en_attente'
             ORDER BY r.date_creation ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * AGENT : voir uniquement SES dossiers (agent_id = son propre id).
     * Peu importe le statut (en_cours, resolue, rejetee) : elles restent
     * ici tant qu'elles lui sont attribuées.
     */
    public function getByAgent($agentId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, c.nom, c.prenom FROM reclamations r
             JOIN client c ON r.client_id = c.id
             WHERE r.agent_id = ?
             ORDER BY r.date_creation DESC"
        );
        $stmt->execute([$agentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * AGENT / ADMIN : prendre en charge une réclamation (statut passe à 'en_cours').
     *
     * $agentId = qui prend en charge (son id de session).
     * On essaie d'enregistrer agent_id ET de mettre le statut à 'en_cours'
     * en une seule requête. MAIS : la colonne agent_id est reliée par une
     * "clé étrangère" (foreign key) qui pointe UNIQUEMENT vers la table
     * `agent`. Si c'est l'ADMIN qui prend en charge, son id n'existe pas
     * dans la table `agent` -> MySQL refuse (erreur de clé étrangère).
     * Dans ce cas précis (catch), on se contente de changer le statut sans
     * bloquer le traitement : ça reste "non assigné" mais au moins ça avance.
     */
    public function prendreEnCharge($reclamationId, $agentId = null)
    {
        if ($agentId) {
            try {
                $stmt = $this->pdo->prepare(
                    "UPDATE reclamations SET agent_id = ?, statut = 'en_cours' WHERE id = ?"
                );
                return $stmt->execute([$agentId, $reclamationId]);
            } catch (PDOException $e) {
                // Cas de l'admin (voir explication ci-dessus) : on met juste le statut
                $stmt = $this->pdo->prepare(
                    "UPDATE reclamations SET statut = 'en_cours' WHERE id = ?"
                );
                return $stmt->execute([$reclamationId]);
            }
        } else {
            // Si aucun agentId n'est fourni du tout, on change juste le statut
            $stmt = $this->pdo->prepare(
                "UPDATE reclamations SET statut = 'en_cours' WHERE id = ?"
            );
            return $stmt->execute([$reclamationId]);
        }
    }

    /**
     * quand l'admin résolvait ou rejetait une réclamation qui n'avait pas encore été
     * "prise en charge" (agent_id encore NULL), le statut changeait mais
     * agent_id restait NULL pour toujours. Résultat : cette réclamation
     * disparaissait de la vue "En attente" (statut changé) SANS jamais
     * apparaître dans "Mes dossiers" d'aucun agent -> elle devenait
     * invisible pour les agents, seul l'admin la voyait dans sa liste globale.
     */
    private function assignerSiNonAssignee($reclamationId, $agentId)
    {
        if (!$agentId) {
            return; // rien à faire si on ne connaît même pas l'id de la personne
        }
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE reclamations SET agent_id = ? WHERE id = ? AND agent_id IS NULL"
            );
            $stmt->execute([$agentId, $reclamationId]);
        } catch (PDOException $e) {
            // Cas de l'admin : voir l'explication complète juste au-dessus.
        }
    }

    /**
     * AGENT / ADMIN : marquer une réclamation comme résolue ou rejetée.
     *
     * $agentId (optionnel) : l'id de la personne qui effectue l'action.
     * S'il est fourni, on essaie d'abord de l'attribuer (voir méthode
     * assignerSiNonAssignee ci-dessus), PUIS on change le statut.
     * date_resolution = NOW() : on enregistre la date/heure exacte du
     * traitement (utile pour des statistiques plus tard, par exemple
     * "temps moyen de traitement d'une réclamation").
     */
    public function changerStatut($reclamationId, $statut, $agentId = null)
    {
        if ($agentId) {
            $this->assignerSiNonAssignee($reclamationId, $agentId);
        }

        $stmt = $this->pdo->prepare(
            "UPDATE reclamations SET statut = ?, date_resolution = NOW() WHERE id = ?"
        );
        return $stmt->execute([$statut, $reclamationId]);
    }

    /**
     * ADMIN (et maintenant aussi AGENT, voir dashboard_agent.php) :
     * récupère TOUTES les réclamations, sans exception, avec le nom du
     * client ET le nom de l'agent qui l'a traitée (si elle en a un).
     *
     * "LEFT JOIN agent" (au lieu de "JOIN" tout court) : très important !
     * Un "JOIN" normal exigerait qu'il y ait TOUJOURS un agent correspondant,
     * et donc ferait DISPARAÎTRE de la liste toutes les réclamations sans
     * agent assigné (agent_id = NULL). Un "LEFT JOIN" garde la réclamation
     * même si agent_id est NULL, et met juste "agent_nom" à NULL dans ce cas
     * (ce qu'on affiche alors comme "Non assigné" dans les vues).
     */
    public function getAll()
    {
        $stmt = $this->pdo->query(
            "SELECT r.*, 
                    CONCAT(c.nom, ' ', c.prenom) AS client_nom, 
                    CONCAT(a.nom, ' ', a.prenom) AS agent_nom
             FROM reclamations r
             JOIN client c ON r.client_id = c.id
             LEFT JOIN agent a ON r.agent_id = a.id
             ORDER BY r.date_creation DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * AGENT / ADMIN : supprimer définitivement une réclamation.
     * Attention : DELETE = suppression réelle et irréversible dans la base
     * (contrairement à changerStatut() qui ne fait que changer le statut).
     */
    public function delete($reclamationId)
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM reclamations WHERE id = ?"
        );
        return $stmt->execute([$reclamationId]);
    }
}
