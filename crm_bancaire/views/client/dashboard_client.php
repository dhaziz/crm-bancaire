<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/ClientController.php';

AuthController::verifierRole('client'); // bloque l'accès si pas client connecté

$clientController = new ClientController();
$profil = $clientController->getProfil();
$solde = $clientController->getSolde();
$cartes = $clientController->getCartes();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Espace Client - CRM Banque</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Bonjour, <?= htmlspecialchars($profil['prenom']) ?> 👋</h2>

    <div class="carte-solde">
        <p>Solde disponible</p>
        <h1><?= number_format($solde, 2) ?> TND</h1>
    </div>

    <h3>Mes cartes</h3>
    <div class="liste-cartes">
        <?php if (empty($cartes)): ?>
            <p>Aucune carte enregistrée.</p>
        <?php else: ?>
            <?php foreach ($cartes as $carte): ?>
                <div class="carte-item">
                    <span>**** **** **** <?= substr($carte['numero_carte'], -4) ?></span>
                    <span class="statut-<?= $carte['statut'] ?>"><?= ucfirst($carte['statut']) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="actions">
        <!-- Liens corrigés pour correspondre exactement aux noms de vos fichiers -->
        <a href="reclamation_client.php" class="btn">Déclarer une réclamation</a>
        <a href="soldes_client.php" class="btn-secondaire">Voir mes réclamations</a>
        <a href="operations.php" class="btn-secondaire">Effectuer un virement</a>
        <a href="historique.php" class="btn-secondaire">Mon historique</a>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>