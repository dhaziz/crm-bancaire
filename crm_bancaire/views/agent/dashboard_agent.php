<?php
/**
 * =====================================================================
 * TABLEAU DE BORD AGENT (dashboard_agent.php)
 * =====================================================================
 * Cette page fait DEUX choses en un seul fichier :
 * 1) Elle traite les actions (prendre en charge / résoudre / rejeter /
 *    supprimer) quand on clique sur un lien avec ?action=...
 * 2) Elle affiche ensuite le tableau de bord (3 sections : en attente,
 *    mes dossiers, vue globale).
 *
 * Note : "method_exists(...)" est utilisé plusieurs fois ci-dessous comme
 * filet de sécurité (defensive programming) : besh (pour) que le code ne
 * plante jamais si jamais une méthode attendue n'existe pas encore dans
 * le contrôleur (ex: si quelqu'un renomme une méthode plus tard).
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sécurité native : seul un AGENT connecté peut voir cette page
// (contrairement à AgentController qui autorise aussi l'Admin, ICI
// on bloque bien l'Admin car ce dashboard est spécifique à l'agent)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'agent') {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AgentController.php';
require_once __DIR__ . '/../../includes/csrf.php';

$agentController = new AgentController();
$jetonCsrf = csrf_token(); // utilisé pour sécuriser les liens "Prendre en charge / Résoudre / ..."
$idAgent = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

// ==========================================================================
// TRAITEMENT DES ACTIONS (PRENDRE, RÉSOUDRE, REJETER, SUPPRIMER)
// ==========================================================================
// Ces actions arrivent via des liens du type :
// dashboard_agent.php?action=resoudre&id=5&csrf=xxxx
if (isset($_GET['action']) && isset($_GET['id'])) {
    // 🔒 SÉCURITÉ (AJOUT) : vérifie que le lien cliqué contient bien le jeton CSRF
    // de la session en cours. Sans ça, un lien piégé externe pourrait forcer
    // un agent connecté à supprimer/résoudre une réclamation à son insu.
    csrf_verifier_ou_bloquer($_GET['csrf'] ?? null);

    $action = $_GET['action'];
    $idReclamation = intval($_GET['id']);

    // 1. ACTION : PRENDRE EN CHARGE
    if ($action === 'prendre') {
        if (method_exists($agentController, 'prendreEnChargeReclamation')) {
            $agentController->prendreEnChargeReclamation($idReclamation, $idAgent);
        } elseif (method_exists($agentController, 'prendreEnCharge')) {
            // ReflectionMethod = un outil PHP qui permet d'INSPECTER une
            // méthode (ici, combien de paramètres elle accepte) SANS
            // l'exécuter. Utilisé ici besh (pour) savoir s'il faut envoyer
            // 1 ou 2 arguments, selon la version de la méthode disponible.
            $reflector = new ReflectionMethod($agentController, 'prendreEnCharge');
            $reflector->getNumberOfParameters() >= 2 ? $agentController->prendreEnCharge($idReclamation, $idAgent) : $agentController->prendreEnCharge($idReclamation);
        }
    }
    
    // 2. ACTION : RÉSOUDRE
    elseif ($action === 'resoudre') {
        // ⚠️ CORRECTION : on transmet désormais $idAgent, sinon la réclamation
        // n'était jamais rattachée à l'agent qui la résout (voir models/Reclamation.php)
        if (method_exists($agentController, 'resoudreReclamation')) {
            $agentController->resoudreReclamation($idReclamation, $idAgent);
        } elseif (method_exists($agentController, 'resoudre')) {
            $agentController->resoudre($idReclamation, $idAgent);
        } elseif (method_exists($agentController, 'modifierStatut')) {
            $agentController->modifierStatut($idReclamation, 'resolu');
        }
    }
    
    // 3. ACTION : REJETER
    elseif ($action === 'rejeter') {
        // ⚠️ Même correction que pour "resoudre" ci-dessus
        if (method_exists($agentController, 'rejeterReclamation')) {
            $agentController->rejeterReclamation($idReclamation, $idAgent);
        } elseif (method_exists($agentController, 'rejeter')) {
            $agentController->rejeter($idReclamation, $idAgent);
        } elseif (method_exists($agentController, 'modifierStatut')) {
            $agentController->modifierStatut($idReclamation, 'rejete');
        }
    }

    // 4. ACTION : SUPPRIMER
    elseif ($action === 'supprimer') {
        if (method_exists($agentController, 'supprimerReclamation')) {
            $agentController->supprimerReclamation($idReclamation);
        }
    }

    // Redirection propre après traitement : on revient sur cette même page,
    // SANS les paramètres ?action=...&id=..., besh (pour) éviter que
    // l'action se répète bêtement si l'utilisateur rafraîchit la page (F5).
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Les 3 listes affichées plus bas dans la page :
$enAttente = $agentController->getReclamationsEnAttente();   // section 1 : le "pool" commun, personne ne les a encore prises
$mesReclamations = $agentController->getMesReclamations();   // section 2 : uniquement CELLES de cet agent (agent_id = lui)
$toutesReclamations = $agentController->getToutesReclamations(); // section 3 (AJOUT) : vue globale, TOUTES les réclamations sans exception

// Libellés pour l'affichage propre des statuts (utilisés dans la vue globale)
// besh (pour) afficher "En attente" au lieu de "en_attente" brut à l'écran
$labelsStatut = [
    'en_attente' => 'En attente',
    'en_cours'   => 'En cours',
    'resolue'    => 'Résolue',
    'rejetee'    => 'Rejetée'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Espace Agent - Zitouna Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Bonjour, <?= htmlspecialchars($_SESSION['prenom'] ?? 'Agent') ?> 👋</h2>

    <div class="stats-rapides">
        <div class="stat-box box-attente">
            <p>En attente</p>
            <h1><?= count($enAttente) ?></h1>
        </div>
        <div class="stat-box box-dossiers">
            <p>Mes dossiers en cours</p>
            <h1><?= count($mesReclamations) ?></h1>
        </div>
    </div>

    <!-- TABLEAU 1 : RÉCLAMATIONS EN ATTENTE -->
    <h3>Réclamations en attente (Disponibles)</h3>
    <?php if (empty($enAttente)): ?>
        <p class="empty-message">Aucune réclamation en attente.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Pièce Jointe</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($enAttente as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars(($r['nom'] ?? '') . ' ' . ($r['prenom'] ?? '')) ?></td>
                        <td><?= ucfirst(str_replace('_', ' ', $r['type'] ?? '')) ?></td>
                        <td><?= htmlspecialchars($r['description'] ?? '') ?></td>
                        
                        <!-- AFFICHAGE DE LA PHOTO / CAPTURE -->
                        <td style="text-align: center;">
                            <?php if (!empty($r['capture'])): ?>
                                <a href="../../uploads/reclamations/<?= htmlspecialchars($r['capture']) ?>" 
                                   target="_blank" 
                                   class="btn-piece-jointe" 
                                   title="Cliquer pour agrandir l'image">
                                    📷 Voir la photo
                                </a>
                            <?php else: ?>
                                <span class="badge-aucun">Aucune</span>
                            <?php endif; ?>
                        </td>

                        <td><?= !empty($r['date_creation']) ? date('d/m/Y', strtotime($r['date_creation'])) : '-' ?></td>
                        <td>
                            <a href="<?= $_SERVER['PHP_SELF'] ?>?action=prendre&id=<?= $r['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" class="btn">Prendre en charge</a>
                            <a href="<?= $_SERVER['PHP_SELF'] ?>?action=supprimer&id=<?= $r['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" class="btn btn-supprimer" onclick="return confirm('Supprimer définitivement cette réclamation ?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <br><hr><br>

    <!-- TABLEAU 2 : DOSSIERS EN COURS DE L'AGENT -->
    <h3>Mes dossiers en cours</h3>
    <?php if (empty($mesReclamations)): ?>
        <p class="empty-message">Vous n'avez pris en charge aucun dossier pour le moment.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Pièce Jointe</th>
                    <th>Date</th>
                    <th>Actions de traitement</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mesReclamations as $mr): ?>
                    <tr>
                        <td><?= htmlspecialchars(($mr['nom'] ?? '') . ' ' . ($mr['prenom'] ?? '')) ?></td>
                        <td><?= ucfirst(str_replace('_', ' ', $mr['type'] ?? '')) ?></td>
                        <td><?= htmlspecialchars($mr['description'] ?? '') ?></td>

                        <!-- AFFICHAGE DE LA PHOTO / CAPTURE -->
                        <td style="text-align: center;">
                            <?php if (!empty($mr['capture'])): ?>
                                <a href="../../uploads/reclamations/<?= htmlspecialchars($mr['capture']) ?>" 
                                   target="_blank" 
                                   class="btn-piece-jointe" 
                                   title="Cliquer pour agrandir l'image">
                                    📷 Voir la photo
                                </a>
                            <?php else: ?>
                                <span class="badge-aucun">Aucune</span>
                            <?php endif; ?>
                        </td>

                        <td><?= !empty($mr['date_creation']) ? date('d/m/Y', strtotime($mr['date_creation'])) : '-' ?></td>
                        <td>
                            <!-- Bouton Résoudre (Vert) -->
                            <a href="<?= $_SERVER['PHP_SELF'] ?>?action=resoudre&id=<?= $mr['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" class="btn btn-valider" onclick="return confirm('Confirmer la résolution de cette réclamation ?');">Résoudre</a>
                            
                            <!-- Bouton Rejeter (Rouge) -->
                            <a href="<?= $_SERVER['PHP_SELF'] ?>?action=rejeter&id=<?= $mr['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" class="btn btn-annuler" onclick="return confirm('Êtes-vous sûr de vouloir rejeter cette réclamation ?');">Rejeter</a>
                            
                            <!-- Bouton Supprimer (Noir/Gris) -->
                            <a href="<?= $_SERVER['PHP_SELF'] ?>?action=supprimer&id=<?= $mr['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" class="btn btn-supprimer" onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement cette réclamation ?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <br><hr><br>

    <!-- ======================================================== -->
    <!-- TABLEAU 3 (AJOUT) : VUE GLOBALE - TOUTES LES RÉCLAMATIONS -->
    <!-- ======================================================== -->
    <!-- Permet de voir le statut de TOUTES les réclamations, y compris
         celles traitées directement par l'admin (donc invisibles dans
         "Mes dossiers" puisqu'elles ne sont rattachées à aucun agent).
         C'est une vue en lecture seule : pas de boutons d'action ici,
         pour éviter de dupliquer le traitement déjà fait ailleurs. -->
    <h3>Vue globale : toutes les réclamations</h3>
    <?php if (empty($toutesReclamations)): ?>
        <p class="empty-message">Aucune réclamation enregistrée pour le moment.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Traité par</th>
                    <th>Statut</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($toutesReclamations as $tr): ?>
                    <tr>
                        <td><?= htmlspecialchars($tr['client_nom'] ?? '') ?></td>
                        <td><?= ucfirst(str_replace('_', ' ', $tr['type'] ?? '')) ?></td>
                        <td><?= htmlspecialchars($tr['description'] ?? '') ?></td>
                        <td>
                            <?php if (!empty($tr['agent_nom'])): ?>
                                <?= htmlspecialchars($tr['agent_nom']) ?>
                            <?php elseif (in_array($tr['statut'], ['resolue', 'rejetee'])): ?>
                                <em>Admin (direction)</em>
                            <?php else: ?>
                                <span style="color:#888;">— Non assigné —</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="statut-<?= $tr['statut'] ?>">
                                <?= $labelsStatut[$tr['statut']] ?? $tr['statut'] ?>
                            </span>
                        </td>
                        <td><?= !empty($tr['date_creation']) ? date('d/m/Y', strtotime($tr['date_creation'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<style>
.stats-rapides {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}
.stat-box {
    padding: 1.5rem;
    border-radius: 8px;
    color: white;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}
.box-attente { background: linear-gradient(135deg, #C5A059 0%, #9E7D3B 100%); }
.box-dossiers { background: linear-gradient(135deg, #0A5C36 0%, #074327 100%); }
.stat-box p { font-size: 0.9rem; text-transform: uppercase; margin: 0; opacity: 0.9; }
.stat-box h1 { font-size: 2.5rem; margin-top: 0.5rem; font-weight: 700; }
.empty-message { background-color: #F7FAFC; padding: 1rem; border-left: 4px solid #CBD5E0; color: #718096; border-radius: 4px; }

/* Design du bouton Pièce Jointe */
.btn-piece-jointe {
    display: inline-block;
    background-color: #EBF8FF;
    color: #2B6CB0;
    border: 1px solid #BEE3F8;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}
.btn-piece-jointe:hover {
    background-color: #0A5C36;
    color: white;
    border-color: #0A5C36;
}
.badge-aucun {
    color: #A0AEC0;
    font-size: 0.85rem;
    font-style: italic;
}

/* Design des boutons actions */
.btn-valider {
    background-color: #28a745 !important;
    color: white !important;
    padding: 6px 12px;
    border-radius: 4px;
    text-decoration: none;
    margin-right: 5px;
}
.btn-annuler {
    background-color: #dc3545 !important;
    color: white !important;
    padding: 6px 12px;
    border-radius: 4px;
    text-decoration: none;
    margin-right: 5px;
}
.btn-supprimer {
    background-color: #343a40 !important;
    color: white !important;
    padding: 6px 12px;
    border-radius: 4px;
    text-decoration: none;
}
.btn-valider:hover { background-color: #218838 !important; }
.btn-annuler:hover { background-color: #c82333 !important; }
.btn-supprimer:hover { background-color: #23272b !important; }
</style>

</body>
</html>