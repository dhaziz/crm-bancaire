<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/AgentController.php';

AuthController::verifierRole('agent');

$agentController = new AgentController();

// Traitement des actions envoyées en GET (prendre, resoudre, rejeter)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    switch ($_GET['action']) {
        case 'prendre':
            $agentController->prendreEnCharge($id);
            break;
        case 'resoudre':
            $agentController->resoudre($id);
            break;
        case 'rejeter':
            $agentController->rejeter($id);
            break;
    }

    // Redirige pour éviter le renvoi du formulaire au rechargement
    header('Location: reclamations.php');
    exit();
}

$mesReclamations = $agentController->getMesReclamations();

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
    <title>Mes dossiers - CRM Banque</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Mes dossiers en cours</h2>

    <?php if (empty($mesReclamations)): ?>
        <p>Aucun dossier assigné pour le moment.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mesReclamations as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['nom'] . ' ' . $r['prenom']) ?></td>
                        <td><?= ucfirst(str_replace('_', ' ', $r['type'])) ?></td>
                        <td><?= htmlspecialchars($r['description']) ?></td>
                        <td><span class="statut-<?= $r['statut'] ?>"><?= $labelsStatut[$r['statut']] ?></span></td>
                        <td>
                            <?php if ($r['statut'] === 'en_cours'): ?>
                                <a href="?action=resoudre&id=<?= $r['id'] ?>" class="btn">Résoudre</a>
                                <a href="?action=rejeter&id=<?= $r['id'] ?>" class="btn-danger">Rejeter</a>
                            <?php else: ?>
                                <em>Terminé</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="dashboard.php" class="btn-secondaire">Retour au dashboard</a>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
