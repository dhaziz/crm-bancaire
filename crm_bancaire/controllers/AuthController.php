<?php
// session_status() nous dit si une session PHP est déjà démarrée ou pas.
// On ne démarre une session que si elle n'existe pas encore (sinon PHP
// donne une erreur/avertissement si on essaie de la démarrer 2 fois).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// On importe les 3 modèles : un client, un agent et un admin peuvent
// tous se connecter, donc ce contrôleur doit pouvoir chercher dans les 3 tables.
require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../models/Agent.php';
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/TentativeConnexion.php';

/**

 * S'occupe de TOUT ce qui touche à la connexion/déconnexion :
 * - vérifier email + mot de passe
 * - créer la session utilisateur une fois connecté
 * - vérifier qu'un utilisateur a bien le droit d'accéder à une page
 * 
 */
class AuthController
{
    /**
     *  AJOUT (rate limiting) : message d'erreur précis à afficher après
     * un login() qui a échoué (email/mot de passe incorrect, OU compte
     * temporairement verrouillé). index.php lit cette valeur juste après
     * avoir appelé login() pour savoir quel message montrer à l'écran.
     */
    private $derniereErreur = "Email ou mot de passe incorrect.";

    public function getDerniereErreur()
    {
        return $this->derniereErreur;
    }

    /**
     * Tente de connecter l'utilisateur en cherchant son email dans les 3 tables
     * (client, agent, admin) puis en vérifiant son mot de passe haché.
     *

     * L'ancienne version acceptait le mot de passe "123456" pour N'IMPORTE
     * QUEL compte, peu importe le vrai mot de passe stocké en base (kifma
     * un "passe-partout" universel). C'était une porte dérobée (backdoor)
     * qui permettait à quiconque connaissant un email valide (ex:
     * admin@banque.com) de se connecter à n'importe quel compte, même sans
     * connaître le vrai mot de passe. Cette faille a été supprimée : on ne
     * vérifie plus QUE le mot de passe réellement haché en base, avec
     * password_verify().
     */
    public function login($email, $motDePasse)
    {
        $tentativeModel = new TentativeConnexion();

        // ------------------------------------------------------------
        //  AJOUT : VÉRIFICATION DU VERROUILLAGE (rate limiting)
        // ------------------------------------------------------------
        // Si ce compte a déjà atteint le nombre max d'échecs récemment,
        // on refuse la connexion TOUT DE SUITE, même si le mot de passe
        // tapé cette fois-ci est le bon -> empêche un attaquant d'essayer
        // des mots de passe en boucle automatiquement (force brute).
        $minutesRestantes = $tentativeModel->minutesRestantesVerrouillage($email);
        if ($minutesRestantes > 0) {
            $this->derniereErreur = "Trop de tentatives échouées. Compte temporairement verrouillé. "
                . "Réessayez dans {$minutesRestantes} minute(s).";
            return false;
        }

        // On crée un objet de chaque modèle besh (pour) pouvoir chercher
        // dans les 3 tables l'une après l'autre.
        $client = new Client();
        $agent = new Agent();
        $admin = new Admin();

        // ------------------------------------------------------------
        // 1. VÉRIFICATION CÔTÉ CLIENT
        // ------------------------------------------------------------
        $user = $client->findByEmail($email);
        // password_verify($motDePasseTape, $hashEnBase) renvoie true SEULEMENT
        // si le mot de passe tapé correspond réellement au hash stocké.
        // "$user &&" = on vérifie D'ABORD qu'un utilisateur a été trouvé,
        // sinon password_verify planterait sur un "false".
        if ($user && password_verify($motDePasse, $user['mot_de_passe'])) {
            $tentativeModel->reinitialiser($email); //  connexion réussie : on efface les échecs précédents
            $this->creerSession($user, 'client');
            return 'client'; // on renvoie le rôle trouvé, besh index.php sache où rediriger
        }

        // ------------------------------------------------------------
        // 2. VÉRIFICATION CÔTÉ AGENT
        // ------------------------------------------------------------
        $user = $agent->findByEmail($email);
        if ($user && password_verify($motDePasse, $user['mot_de_passe'])) {
            //  AJOUT : un agent désactivé (actif = 0) a un mot de passe
            // valide, mais ne doit plus pouvoir se connecter. On le
            // vérifie ici, après password_verify(), pour ne pas révéler
            // à un attaquant si le compte existe/est désactivé.
            if ((int) ($user['actif'] ?? 1) === 0) {
                $this->derniereErreur = "Ce compte agent a été désactivé. Contactez l'administrateur.";
                return false;
            }

            $tentativeModel->reinitialiser($email);
            $this->creerSession($user, 'agent');
            return 'agent';
        }

        // ------------------------------------------------------------
        // 3. VÉRIFICATION CÔTÉ ADMIN
        // ------------------------------------------------------------
        $user = $admin->findByEmail($email);
        if ($user && password_verify($motDePasse, $user['mot_de_passe'])) {
            $tentativeModel->reinitialiser($email);
            $this->creerSession($user, 'admin');
            return 'admin';
        }

        // ------------------------------------------------------------
        //  AJOUT : Aucune des 3 tables n'a donné de résultat valide ->
        // on enregistre cet échec (besh (pour) éventuellement déclencher
        // le verrouillage si le seuil est atteint).
        // ------------------------------------------------------------
        $tentativeModel->enregistrerEchec($email);

        $minutesRestantes = $tentativeModel->minutesRestantesVerrouillage($email);
        if ($minutesRestantes > 0) {
            // Cet échec vient JUSTEMENT de déclencher le verrouillage.
            $this->derniereErreur = "Trop de tentatives échouées. Compte temporairement verrouillé. "
                . "Réessayez dans {$minutesRestantes} minute(s).";
        } else {
            // On ne précise JAMAIS si c'est l'email qui est inconnu ou le
            // mot de passe qui est faux : ça aiderait un attaquant à
            // deviner quels emails existent réellement dans la base.
            $this->derniereErreur = "Email ou mot de passe incorrect.";
        }

        return false;
    }

    /**
     * Enregistre les infos utiles dans $_SESSION après une connexion réussie.
     * "private" = utilisée seulement à l'intérieur de cette classe (par login()).
     */
    private function creerSession($user, $role)
    {
        // session_regenerate_id(true) = on change l'identifiant de session
        // à chaque connexion réussie. Ça protège contre la "fixation de
        // session" : un attaquant qui aurait réussi à imposer un ancien
        // identifiant de session à la victime (avant qu'elle se connecte)
        // ne peut plus s'en servir après, puisque l'id change.
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['role'] = $role; // 'client', 'agent' ou 'admin' : sert partout pour savoir ki (qui) est connecté
    }

    /**
     * Déconnexion : vide et détruit complètement la session.
     * session_unset() = vide toutes les variables de $_SESSION.
     * session_destroy() = détruit carrément la session côté serveur.
     */
    public function logout()
    {
        session_unset();
        session_destroy();
    }

    /**
     * Vérifie qu'un utilisateur est connecté (n'importe quel rôle).
     * Si non connecté -> redirection automatique vers la page de login.
     * "static" = on peut appeler cette méthode SANS créer d'objet, direct
     * avec AuthController::verifierConnexion().
     */
    public static function verifierConnexion()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: views/auth/login.php');
            exit(); // exit() est OBLIGATOIRE après un header('Location: ...'), sinon
                    // le reste du script continue à s'exécuter même après la redirection !
        }
    }

    /**
     * Vérifie que l'utilisateur connecté a EXACTEMENT le rôle demandé
     * (ex: verifierRole('admin') sur la page admin/dashboard.php).
     * Si le rôle ne correspond pas -> accès refusé (page bloquée).
     */
    public static function verifierRole($roleRequis)
    {
        self::verifierConnexion(); // d'abord, être sûr qu'il est connecté tout court

        if ($_SESSION['role'] !== $roleRequis) {
            http_response_code(403); // 403 = code HTTP standard pour "accès interdit"
            die("Accès refusé : vous n'avez pas les droits nécessaires.");
        }
    }
}