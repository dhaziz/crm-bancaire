<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Parametre.php';

/**
 * Empêche une attaque "par force brute" (essayer plein de mots de passe
 * automatiquement jusqu'à tomber sur le bon) : après un certain nombre
 * d'échecs consécutifs (5 par défaut, configurable), l'email est
 * temporairement verrouillé (15 minutes par défaut, configurable),
 * même si le BON mot de passe est tapé entre-temps.
 * 
 */
class TentativeConnexion
{
    private $pdo;
    private $parametreModel;

    public function __construct()
    {
        global $pdo;
        $this->pdo = $pdo;
        $this->parametreModel = new Parametre();
    }

    /**
     * Vérifie si cet email est actuellement verrouillé.
     * Renvoie le nombre de MINUTES restantes (entier > 0) si verrouillé,
     * ou 0 si l'email peut tenter de se connecter normalement.
     */
    public function minutesRestantesVerrouillage($email)
    {
        $stmt = $this->pdo->prepare(
            "SELECT verrouille_jusqu_a FROM tentatives_connexion WHERE email = ?"
        );
        $stmt->execute([$email]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ligne || empty($ligne['verrouille_jusqu_a'])) {
            return 0; // jamais tenté, ou pas verrouillé
        }

        $finVerrouillage = strtotime($ligne['verrouille_jusqu_a']);
        $maintenant = time();

        if ($finVerrouillage <= $maintenant) {
            return 0; // le verrouillage est expiré
        }

        // ceil() = on arrondit AU-DESSUS, besh (pour) ne jamais afficher
        // "0 minute restante" alors qu'il en reste quelques secondes.
        return (int) ceil(($finVerrouillage - $maintenant) / 60);
    }

    /**
     * Enregistre un échec de connexion pour cet email. Si le nombre
     * d'échecs consécutifs atteint le seuil configuré, on verrouille le
     * compte pour la durée configurée.
     */
    public function enregistrerEchec($email)
    {
        $maxTentatives = (int) $this->parametreModel->get('max_tentatives_login', 5);
        $dureeMinutes = (int) $this->parametreModel->get('duree_verrouillage_minutes', 15);

        $stmt = $this->pdo->prepare("SELECT nombre_echecs FROM tentatives_connexion WHERE email = ?");
        $stmt->execute([$email]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

        $nouveauNombre = $ligne ? ((int) $ligne['nombre_echecs'] + 1) : 1;

        // Si on atteint (ou dépasse) le seuil -> on verrouille pour
        // $dureeMinutes minutes à partir de MAINTENANT.
        $verrouilleJusqua = null;
        if ($nouveauNombre >= $maxTentatives) {
            $verrouilleJusqua = date('Y-m-d H:i:s', time() + ($dureeMinutes * 60));
        }

        // "INSERT ... ON DUPLICATE KEY UPDATE" = crée la ligne si elle
        // n'existe pas encore, ou la met à jour si elle existe déjà (email
        // est la clé primaire). Évite d'avoir à faire un SELECT puis un
        // choix INSERT/UPDATE séparé.
        $stmt = $this->pdo->prepare(
            "INSERT INTO tentatives_connexion (email, nombre_echecs, verrouille_jusqu_a, derniere_tentative)
             VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                nombre_echecs = ?,
                verrouille_jusqu_a = ?, 
                derniere_tentative = NOW()"
        );
        return $stmt->execute([$email, $nouveauNombre, $verrouilleJusqua, $nouveauNombre, $verrouilleJusqua]);
    }

    /**
     * Réinitialise le compteur d'échecs après une connexion RÉUSSIE
     * (besh (pour) qu'un vrai propriétaire de compte, qui s'était juste
     * trompé 2-3 fois avant de retrouver son mot de passe, ne reste pas
     * pénalisé pour rien la fois suivante).
     */
    public function reinitialiser($email)
    {
        $stmt = $this->pdo->prepare("DELETE FROM tentatives_connexion WHERE email = ?");
        return $stmt->execute([$email]);
    }
}
