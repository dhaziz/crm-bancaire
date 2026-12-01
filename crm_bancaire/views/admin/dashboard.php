<?php
/**
 * C'est la page d'accueil du Directeur (Admin) : statistiques globales
 * en haut, puis la liste COMPLÈTE de toutes les réclamations (contrairement
 * à l'agent qui ne voit d'abord que "en attente" + "les siennes").
 * L'admin peut agir sur n'importe quelle réclamation directement depuis
 * ce tableau (prendre en charge, résoudre, rejeter, supprimer), via les
 * liens qui pointent vers index.php?action=...
 */

// Démarrage de la session si elle n'est pas active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/AdminController.php';
require_once __DIR__ . '/../../includes/csrf.php';

// Vérification que seul l'Admin peut accéder à cette page (bloque tout de
// suite un Agent ou un Client qui essaierait d'ouvrir cette URL directement)
AuthController::verifierRole('admin');

$adminController = new AdminController();
$jetonCsrf = csrf_token(); // utilisé pour sécuriser les liens Prendre en charge / Résoudre / Rejeter / Supprimer
$stats = $adminController->getStats();
$reclamations = $adminController->getToutesReclamations(); // TOUTES les réclamations, peu importe le statut ou qui les traite

// Libellés pour l'affichage propre des statuts (yaani : au lieu d'afficher
// "en_attente" brut, on montre "En attente" à l'écran)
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
    <title>Espace Admin / Directeur - CRM Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Tableau de bord Administrateur (Directeur)</h2>

    <!-- ======================================================== -->
    <!-- 1. MESSAGES D'ALERTE / FEEDBACK DE L'ACTION EN COURS    -->
    <!-- ======================================================== -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php 
                switch ($_GET['success']) {
                    case 'assigned': echo "✅ Réclamation prise en charge avec succès !"; break;
                    case 'resolved': echo "✅ Réclamation marquée comme résolue !"; break;
                    case 'rejected': echo "🚫 Réclamation rejetée."; break;
                    case 'deleted':  echo "🗑️ Réclamation supprimée définitivement."; break;
                }
            ?>
        </div>
    <?php elseif (isset($_GET['error'])): ?>
        <div class="alert alert-danger">
             Une erreur est survenue lors du traitement de la requête.
        </div>
    <?php endif; ?>

    <!-- ======================================================== -->
    <!-- 2. STATISTIQUES RAPIDES D'EXPLOITATION                   -->
    <!-- ======================================================== -->
    <div class="stats-rapides">
        <div class="stat-box">
            <p>Clients</p>
            <h1><?= $stats['total_clients'] ?></h1>
        </div>
        <div class="stat-box">
            <p>Agents</p>
            <h1><?= $stats['total_agents'] ?></h1>
        </div>
        <div class="stat-box">
            <p>Réclamations totales</p>
            <h1><?= $stats['total_reclamations'] ?></h1>
        </div>
        <div class="stat-box">
            <p>En attente</p>
            <h1><?= $stats['reclamations_en_attente'] ?></h1>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- 3. GESTION DIRECTE (MÊMES TÂCHES QUE L'AGENT + SUPPRESSION) -->
    <!-- ======================================================== -->
    <h3>Gestion et Traitement Direct des Réclamations</h3>

    <?php if (empty($reclamations)): ?>
        <p>Aucune réclamation enregistrée.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Message / Description</th>
                    <th>Photo / Pièce jointe</th>
                    <th>Agent / Traité par</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th>Actions (Mêmes tâches Agent + Admin)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reclamations as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['client_nom']) ?></td>
                        <td><?= ucfirst(str_replace('_', ' ', $r['type'])) ?></td>
                        <td><?= htmlspecialchars($r['description'] ?? $r['message'] ?? $r['sujet'] ?? '—') ?></td>
                        
                        <!-- AFFICHAGE PHOTO -->
                        <td style="text-align: center;">
                            <?php 
                                $imageFile = !empty($r['photo']) ? $r['photo'] : 
                                            (!empty($r['piece_jointe']) ? $r['piece_jointe'] : 
                                            (!empty($r['fichier']) ? $r['fichier'] : 
                                            (!empty($r['image']) ? $r['image'] : 
                                            (!empty($r['file_path']) ? $r['file_path'] : null))));

                                $dossierUploads = __DIR__ . '/../../uploads/';
                                $fichierExiste = $imageFile && file_exists($dossierUploads . $imageFile);
                            ?>

                            <?php if ($imageFile): ?>
                                <?php if ($fichierExiste): ?>
                                    <a href="../../uploads/<?= htmlspecialchars($imageFile) ?>" target="_blank" title="Cliquez pour agrandir">
                                        <img src="../../uploads/<?= htmlspecialchars($imageFile) ?>" 
                                             alt="Pièce jointe" 
                                             style="width: 45px; height: 45px; object-fit: cover; border-radius: 5px; border: 1px solid #007bff;">
                                    </a>
                                <?php else: ?>
                                    <a href="../../uploads/<?= htmlspecialchars($imageFile) ?>" target="_blank" style="color: #d9534f; font-size: 0.8em;">
                                        ⚠️ <?= htmlspecialchars($imageFile) ?>
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color: #aaa; font-style: italic;">Aucune</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if (!empty($r['agent_nom'])): ?>
                                <strong><?= htmlspecialchars($r['agent_nom']) ?></strong>
                            <?php else: ?>
                                <span style="color: #888;">— Non assigné —</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="statut-<?= $r['statut'] ?>">
                                <?= $labelsStatut[$r['statut']] ?? $r['statut'] ?>
                            </span>
                        </td>

                        <td><?= date('d/m/Y', strtotime($r['date_creation'])) ?></td>

                        <!-- LES TÂCHES EXACTES DE L'AGENT DISPONIBLES EN DIRECT POUR L'ADMIN -->
                        <td class="actions">
                            
                            <?php if ($r['statut'] !== 'resolue' && $r['statut'] !== 'rejetee'): ?>
                                
                                <!-- 1. Prendre en charge (si en attente) -->
                                <?php if ($r['statut'] === 'en_attente'): ?>
                                    <a href="../../index.php?action=prendre_charge&id=<?= $r['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" 
                                       class="btn-action btn-prendre" 
                                       title="Prendre en charge">
                                       ✋ Prendre en charge
                                    </a>
                                <?php endif; ?>

                                <!-- 2. Résoudre directement (Tâche Agent) -->
                                <a href="../../index.php?action=resoudre_reclamation&id=<?= $r['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" 
                                   class="btn-action btn-resoudre" 
                                   onclick="return confirm('Confirmer la résolution de cette réclamation ?');"
                                   title="Marquer comme résolue">
                                   ✅ Résoudre
                                </a>
                                
                                <!-- 3. Rejeter directement (Tâche Agent) -->
                                <a href="../../index.php?action=rejeter_reclamation&id=<?= $r['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" 
                                   class="btn-action btn-rejeter" 
                                   onclick="return confirm('Voulez-vous vraiment rejeter cette réclamation ?');"
                                   title="Rejeter la réclamation">
                                   🚫 Rejeter
                                </a>

                            <?php else: ?>
                                <span style="color: #666; font-size: 0.85em; font-style: italic;">Traitée</span>
                            <?php endif; ?>

                            <!-- 4. Suppression (Action spécifique Admin) -->
                            <a href="../../index.php?action=supprimer_reclamation&id=<?= $r['id'] ?>&csrf=<?= urlencode($jetonCsrf) ?>" 
                               class="btn-action btn-supprimer" 
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement cette réclamation ?');"
                               title="Supprimer définitivement">
                               🗑️
                            </a>

                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div style="margin-top: 20px;">
        <a href="utilisateurs.php" class="btn-secondaire">👥 Gérer les agents & utilisateurs</a>
        <a href="analytics.php" class="btn-secondaire">📊 Dashboard analytique</a>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>