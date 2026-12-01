<?php
/**
 * PAGE "HISTORIQUE" (espace client)
 * Page séparée de la page Virement : le client consulte ici seulement
 * ses opérations (dépôts, retraits, virements envoyés / reçus).
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/ClientController.php';

AuthController::verifierRole('client'); // bloque l'accès si pas client connecté

$clientController = new ClientController();
$solde = $clientController->getSolde();
$transactions = $clientController->getTransactions();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique - Zitouna Banque</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard" style="max-width: 700px; margin: 2rem auto;">
    <h2>Historique de mes opérations 📄</h2>

    <div class="carte-solde">
        <p>Solde disponible</p>
        <h1><?= number_format($solde, 2) ?> TND</h1>
    </div>

    <?php if (empty($transactions)): ?>
        <p>Aucune opération pour le moment.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td>
                            <?php
                            $nomContrepartie = htmlspecialchars(trim(($t['contrepartie_prenom'] ?? '') . ' ' . ($t['contrepartie_nom'] ?? '')));
                            switch ($t['type']) {
                                case 'depot':
                                    echo '⬆️ Dépôt';
                                    break;
                                case 'retrait':
                                    echo '⬇️ Retrait';
                                    break;
                                case 'virement_envoye':
                                    echo '➡️ Virement envoyé' . ($nomContrepartie ? ' à ' . $nomContrepartie : '');
                                    break;
                                case 'virement_recu':
                                    echo '⬅️ Virement reçu' . ($nomContrepartie ? ' de ' . $nomContrepartie : '');
                                    break;
                            }
                            ?>
                        </td>
                        <td><?= number_format($t['montant'], 2) ?> TND</td>
                        <td><?= date('d/m/Y H:i', strtotime($t['date_transaction'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="actions" style="margin-top: 1.5rem;">
        <a href="operations.php" class="btn">Faire un virement</a>
        <a href="dashboard_client.php" class="btn-secondaire">Retour au tableau de bord</a>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
