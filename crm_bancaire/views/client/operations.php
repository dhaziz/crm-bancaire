<?php
/**
 * =====================================================================
 * PAGE "DÉPÔT / RETRAIT" (espace client) — AJOUT
 * =====================================================================
 * Simule une opération bancaire simple : le client dépose ou retire de
 * l'argent. Chaque opération met à jour son solde ET enregistre une
 * ligne dans `transactions`, besh (pour) que le dashboard analytique de
 * l'admin puisse ensuite calculer des statistiques mensuelles réelles.
 * =====================================================================
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/ClientController.php';
require_once __DIR__ . '/../../includes/csrf.php';

AuthController::verifierRole('client'); // bloque l'accès si pas client connecté

$clientController = new ClientController();
$message = '';
$statut = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 🔒 Protection CSRF, comme sur tous les autres formulaires du site
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    // 🔒 MODIF : le dépôt et le retrait ne sont PLUS accessibles depuis
    // l'espace client (ce n'est pas réaliste qu'un client puisse créer de
    // l'argent lui-même). Seuls les agents/admin peuvent désormais faire
    // ces opérations, au guichet, depuis views/agent/clients.php — avec
    // un reçu imprimable remis au client. Le client garde uniquement le
    // virement vers un autre client, qui reste un vrai self-service.
    $typeOperation = 'virement';
    $montant = floatval($_POST['montant'] ?? 0);

    if ($montant <= 0) {
        $message = "Le montant doit être supérieur à 0.";
        $statut = 'error';
    } elseif ($typeOperation === 'virement') {
        // ⭐ AJOUT : virement vers un autre client (email ou numéro de carte)
        $destinataire = preg_replace('/\s+/', '', trim($_POST['cin_destinataire'] ?? ''));
        if ($destinataire === '') {
            $message = "Merci d'indiquer le CIN du destinataire.";
            $statut = 'error';
        } elseif ($clientController->effectuerVirement($destinataire, $montant)) {
            $message = "Virement de " . number_format($montant, 2) . " TND envoyé avec succès.";
            $statut = 'success';
        } else {
            $message = $clientController->getDerniereErreur();
            $statut = 'error';
        }
    } else {
        $message = "Opération invalide.";
        $statut = 'error';
    }
}

$solde = $clientController->getSolde();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Virement - Zitouna Banque</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard" style="max-width: 600px; margin: 2rem auto;">
    <h2>Virement 💸</h2>
    <p style="color:#555; margin-top:-0.5rem;">
        Pour un dépôt ou un retrait d'espèces, merci de vous présenter à votre agence :
        cette opération doit être effectuée par un agent ou l'administrateur, qui vous
        remettra un reçu.
    </p>

    <div class="carte-solde">
        <p>Solde disponible</p>
        <h1><?= number_format($solde, 2) ?> TND</h1>
    </div>

    <?php if (!empty($message)): ?>
        <div style="background-color: <?= $statut === 'success' ? '#C6F6D5' : '#FED7D7' ?>; color: <?= $statut === 'success' ? '#22543D' : '#742A2A' ?>; padding: 1rem; border-radius: 6px; margin: 1rem 0;">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #E2E8F0;">
        <?= csrf_field() ?>

        <div style="margin-bottom: 1.2rem;">
            <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">CIN du destinataire (8 chiffres) :</label>
            <input type="text" name="cin_destinataire" placeholder="ex: 12345678" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" required
                   style="width: 100%; padding: 0.75rem; border: 1px solid #CBD5E0; border-radius: 6px; box-sizing: border-box;">
        </div>

        <div style="margin-bottom: 1.2rem;">
            <label style="display: block; font-weight: 600; margin-bottom: 0.5rem;">Montant (TND) :</label>
            <input type="number" name="montant" step="0.01" min="0.01" required
                   style="width: 100%; padding: 0.75rem; border: 1px solid #CBD5E0; border-radius: 6px; box-sizing: border-box;">
        </div>

        <button type="submit" style="width: 100%; padding: 0.8rem; border: none; background-color: #0A5C36; color: white; font-weight: bold; border-radius: 6px; cursor: pointer;">
            Valider le virement
        </button>
    </form>

    <div class="actions" style="margin-top: 1.5rem;">
        <a href="historique.php" class="btn-secondaire">Voir mon historique</a>
    </div>

    <div class="actions" style="margin-top: 1.5rem;">
        <a href="dashboard_client.php" class="btn-secondaire">Retour au tableau de bord</a>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
