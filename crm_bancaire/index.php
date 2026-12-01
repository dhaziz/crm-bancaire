<?php
/**
 * =====================================================================
 * index.php — LE POINT D'ENTRÉE / "ROUTEUR" DU SITE
 * =====================================================================
 * C'est le fichier vers lequel pointent :
 * - le formulaire de connexion (login.php envoie son POST ici)
 * - tous les liens d'action (résoudre, rejeter, supprimer, prendre en
 *   charge une réclamation) depuis les dashboards admin/agent
 *
 * Il ne contient AUCUN affichage HTML : il reçoit une requête, décide
 * quoi faire, et redirige (header('Location: ...')) vers la bonne page.
 * =====================================================================
 */

// Démarrage de la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclusion des contrôleurs nécessaires + du helper CSRF (voir includes/csrf.php)
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/AgentController.php';
require_once __DIR__ . '/includes/csrf.php';

// ========================================================
// 1. TRAITEMENT DES ACTIONS DES RÉCLAMATIONS (Requêtes GET)
// ========================================================
// Ces actions arrivent via des liens du type :
// index.php?action=resoudre_reclamation&id=5&csrf=xxxx
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    // Liste blanche des actions autorisées ici (yaani : seules CES valeurs
    // précises sont acceptées, tout le reste est ignoré par ce bloc).
    $actionsAgent = ['supprimer_reclamation', 'prendre_charge', 'resoudre_reclamation', 'rejeter_reclamation'];

    if (in_array($action, $actionsAgent)) {

        // 🔒 SÉCURITÉ 1 : On autorise SEULEMENT l'AGENT ou l'ADMIN (Directeur)
        // à déclencher ces actions. Un client connecté, ou un visiteur pas
        // connecté du tout, ne doit jamais pouvoir arriver jusqu'ici.
        if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['agent', 'admin'])) {

            // 🔒 SÉCURITÉ 2 (AJOUT) : Protection CSRF.
            // Ces actions modifient des données (suppression, changement de
            // statut...). Sans jeton CSRF, un lien piégé sur un autre site
            // pourrait forcer un agent connecté à supprimer une réclamation
            // à son insu, juste en cliquant un lien (même sans le vouloir,
            // ex: image cachée dans un email). On vérifie donc que le
            // paramètre ?csrf=... correspond bien au jeton secret de sa
            // propre session. Si ça ne correspond pas -> arrêt immédiat.
            csrf_verifier_ou_bloquer($_GET['csrf'] ?? null);

            if (isset($_GET['id']) && !empty($_GET['id'])) {
                // intval() = on force en nombre entier, besh (pour) qu'on ne
                // puisse jamais glisser autre chose qu'un id numérique ici.
                $reclamationId = intval($_GET['id']);
                $agentController = new AgentController();

                // Récupération de l'ID de l'utilisateur connecté (Admin ou Agent)
                $userId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

                // Variable pour savoir vers quel dashboard rediriger à la fin
                // (l'admin et l'agent n'ont pas le même tableau de bord).
                $redirectDashboard = ($_SESSION['role'] === 'admin')
                    ? '/tpphp/crm_bancaire/views/admin/dashboard.php'
                    : '/tpphp/crm_bancaire/views/agent/dashboard_agent.php';

                // --- ACTION 1 : Supprimer une réclamation ---
                if ($action === 'supprimer_reclamation') {
                    if ($agentController->supprimerReclamation($reclamationId)) {
                        header("Location: {$redirectDashboard}?success=deleted");
                    } else {
                        header("Location: {$redirectDashboard}?error=failed");
                    }
                    exit(); // TOUJOURS exit() après un header('Location: ...') !
                }

                // --- ACTION 2 : Prendre en charge une réclamation ---
                if ($action === 'prendre_charge') {
                    // On passe $reclamationId ET $userId, besh (pour) assigner
                    // le dossier à cet Agent/Admin précis.
                    $resultat = false;
                    if (method_exists($agentController, 'prendreEnCharge')) {
                        try {
                            $resultat = $agentController->prendreEnCharge($reclamationId, $userId);
                        } catch (ArgumentCountError $e) {
                            // Filet de sécurité si jamais la méthode n'accepte
                            // qu'un seul argument dans une version future.
                            $resultat = $agentController->prendreEnCharge($reclamationId);
                        }
                    }

                    if ($resultat) {
                        header("Location: {$redirectDashboard}?success=assigned");
                    } else {
                        header("Location: {$redirectDashboard}?error=failed");
                    }
                    exit();
                }

                // --- ACTION 3 : Marquer comme résolue ---
                if ($action === 'resoudre_reclamation') {
                    // $userId permet d'attribuer automatiquement la réclamation
                    // à l'agent/admin qui la résout, si elle n'a personne
                    // d'assigné pour l'instant (voir la correction détaillée
                    // dans models/Reclamation.php, méthode assignerSiNonAssignee).
                    $resultat = $agentController->resoudre($reclamationId, $userId);

                    if ($resultat) {
                        header("Location: {$redirectDashboard}?success=resolved");
                    } else {
                        header("Location: {$redirectDashboard}?error=failed");
                    }
                    exit();
                }

                // --- ACTION 4 : Rejeter la réclamation ---
                if ($action === 'rejeter_reclamation') {
                    // Même logique d'attribution automatique que pour "résoudre" ci-dessus
                    $resultat = $agentController->rejeter($reclamationId, $userId);

                    if ($resultat) {
                        header("Location: {$redirectDashboard}?success=rejected");
                    } else {
                        header("Location: {$redirectDashboard}?error=failed");
                    }
                    exit();
                }
            }
        } else {
            // Si un utilisateur non autorisé (ex: un client, ou personne pas
            // connectée du tout) essaie quand même cette action, on le renvoie
            // direct vers le login, sans exécuter quoi que ce soit.
            header('Location: /tpphp/crm_bancaire/views/auth/login.php');
            exit();
        }
    }
}

// ========================================================
// 2. REDIRECTION AUTOMATIQUE SI L'UTILISATEUR EST DÉJÀ CONNECTÉ
// ========================================================
// Si quelqu'un est déjà connecté (session active) ET arrive sur index.php
// SANS action précise (juste index.php tout court), on le renvoie
// directement vers SON tableau de bord, selon son rôle. Ça évite qu'un
// utilisateur déjà connecté retombe bêtement sur la page de login.
if (isset($_SESSION['role']) && !isset($_GET['action'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: /tpphp/crm_bancaire/views/admin/dashboard.php');
        exit();
    } elseif ($_SESSION['role'] === 'client') {
        header('Location: /tpphp/crm_bancaire/views/client/dashboard_client.php');
        exit();
    } elseif ($_SESSION['role'] === 'agent') {
        header('Location: /tpphp/crm_bancaire/views/agent/dashboard_agent.php');
        exit();
    }
}

// ========================================================
// 3. TRAITEMENT DU FORMULAIRE DE CONNEXION (Requêtes POST)
// ========================================================
// C'est ici qu'arrive le formulaire de views/auth/login.php quand on
// clique sur "Se connecter".
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 🔒 SÉCURITÉ (AJOUT) : on vérifie le jeton CSRF du formulaire de login
    // AVANT de faire quoi que ce soit avec les identifiants reçus.
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    // trim() enlève les espaces avant/après (fréquent en copiant-collant un
    // email depuis un autre endroit, ex: " admin@banque.com " avec espace).
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    $auth = new AuthController();
    $role = $auth->login($email, $motDePasse); // renvoie 'client', 'agent', 'admin', ou false

    if ($role) {
        // Connexion réussie : on redirige selon le rôle trouvé
        if ($role === 'admin') {
            header('Location: /tpphp/crm_bancaire/views/admin/dashboard.php');
            exit();
        } elseif ($_SESSION['role'] === 'client') {
            header('Location: /tpphp/crm_bancaire/views/client/dashboard_client.php');
            exit();
        } elseif ($_SESSION['role'] === 'agent') {
            header('Location: /tpphp/crm_bancaire/views/agent/dashboard_agent.php');
            exit();
        }
    } else {
        // ⭐ AJOUT : on affiche maintenant le message PRÉCIS renvoyé par
        // AuthController (soit "identifiants incorrects", soit "compte
        // verrouillé, réessayez dans X minutes" selon le cas).
        $_SESSION['erreur_login'] = $auth->getDerniereErreur();
        header('Location: /tpphp/crm_bancaire/views/auth/login.php');
        exit();
    }
} else {
    // Si on arrive ici sans action GET connue ET sans POST (ex: quelqu'un
    // ouvre index.php directement dans le navigateur sans être connecté),
    // on le renvoie simplement vers la page de connexion.
    header('Location: /tpphp/crm_bancaire/views/auth/login.php');
    exit();
}
