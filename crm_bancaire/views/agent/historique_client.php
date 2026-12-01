<?php
/**
 * =====================================================================
 * HISTORIQUE D'UN COMPTE CLIENT (espace agent / admin) — ⭐ NOUVELLE PAGE
 * =====================================================================
 * Permet à un Agent ou à l'Admin de consulter TOUTES les opérations
 * (dépôts, retraits, virements envoyés/reçus) d'un client précis, par
 * exemple pour vérifier une réclamation ("débit erroné") ou répondre à
 * une question du client au guichet.
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['agent', 'admin'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AgentController.php';

$agentController = new AgentController();

$clientId = intval($_GET['id'] ?? 0);
if ($clientId <= 0) {
    header('Location: clients.php');
    exit();
}

$client = $agentController->getClientById($clientId);
if (!$client) {
    header('Location: clients.php');
    exit();
}

$historique = $agentController->getHistoriqueClient($clientId);

$roleActuel = $_SESSION['role'];
$lienRetour = $roleActuel === 'admin' ? '../admin/dashboard.php' : 'dashboard_agent.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique de <?= htmlspecialchars($client['nom']) ?> - CRM Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Historique du compte — <?= htmlspecialchars($client['nom'] . ' ' . $client['prenom']) ?></h2>
    <p style="color:#666;">
        Email : <?= htmlspecialchars($client['email']) ?> —
        Solde actuel : <strong><?= number_format($client['solde'], 2) ?> TND</strong>
    </p>

    <?php if (empty($historique)): ?>
        <p>Aucune opération enregistrée pour ce client.</p>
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
                <?php foreach ($historique as $t): ?>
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
        <a href="clients.php" class="btn-secondaire">Retour à la liste des clients</a>
        <a href="<?= $lienRetour ?>" class="btn-secondaire">Retour au dashboard</a>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
