<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/ClientController.php';

AuthController::verifierRole('client');

$clientController = new ClientController();
$reclamations = $clientController->getMesReclamations();

// Traduction des statuts pour l'affichage
$labelsStatut = [
    'en_attente' => 'En attente',
    'en_cours'   => 'En cours de traitement',
    'resolue'    => 'Résolue',
    'rejetee'    => 'Rejetée'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes réclamations - CRM Banque</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Mes réclamations</h2>

    <?php if (empty($reclamations)): ?>
        <p>Vous n'avez encore déclaré aucune réclamation.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reclamations as $r): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($r['date_creation'])) ?></td>
                        <td><?= ucfirst(str_replace('_', ' ', $r['type'])) ?></td>
                        <td><?= htmlspecialchars($r['description']) ?></td>
                        <td><span class="statut-<?= $r['statut'] ?>"><?= $labelsStatut[$r['statut']] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="dashboard_client.php" class="btn-secondaire">Retour a l'accueil</a>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>