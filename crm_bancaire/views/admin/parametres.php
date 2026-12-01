<?php
/**
 * Permet à l'Admin de configurer, SANS TOUCHER AU CODE :
 * - les plafonds journaliers de dépôt et de retrait
 * - le seuil de tentatives de connexion avant verrouillage
 * - la durée du verrouillage
 * 
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Parametre.php';
require_once __DIR__ . '/../../includes/csrf.php';

AuthController::verifierRole('admin');

$parametreModel = new Parametre();
$message = '';
$status = '';

// Liste des clés qu'on autorise à modifier depuis ce formulaire, avec un
// libellé humain + une unité, pour générer le formulaire proprement.
$champsConfigurables = [
    'plafond_depot_jour'         => ['label' => 'Plafond de dépôt journalier',  'unite' => 'TND', 'defaut' => 10000],
    'plafond_retrait_jour'       => ['label' => 'Plafond de retrait journalier', 'unite' => 'TND', 'defaut' => 5000],
    'max_tentatives_login'       => ['label' => 'Nombre max de tentatives de connexion avant verrouillage', 'unite' => 'tentatives', 'defaut' => 5],
    'duree_verrouillage_minutes' => ['label' => 'Durée du verrouillage après échecs', 'unite' => 'minutes', 'defaut' => 15],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    $toutEstValide = true;
    foreach ($champsConfigurables as $cle => $infos) {
        $valeur = floatval($_POST[$cle] ?? -1);
        if ($valeur <= 0) {
            $toutEstValide = false;
        }
    }

    if (!$toutEstValide) {
        $message = "Toutes les valeurs doivent être des nombres strictement positifs.";
        $status = 'error';
    } else {
        foreach ($champsConfigurables as $cle => $infos) {
            $valeur = floatval($_POST[$cle]);
            $parametreModel->set($cle, $valeur);
        }
        $message = "Paramètres mis à jour avec succès.";
        $status = 'success';
    }
}

$valeursActuelles = $parametreModel->getAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paramètres - CRM Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Paramètres de l'application</h2>
    <p style="color:#666; margin-bottom: 20px;">
        Ces réglages s'appliquent immédiatement à toute l'application (client, agent, admin),
        sans avoir besoin de modifier le code.
    </p>

    <?php if ($message): ?>
        <p class="message" style="<?= $status === 'error' ? 'color:#c0392b;background:#fdecea;' : '' ?> padding:10px; border-radius:6px; margin-bottom:15px;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="" class="form-reclamation">
        <?= csrf_field() ?>

        <?php foreach ($champsConfigurables as $cle => $infos): ?>
            <label for="<?= $cle ?>"><?= htmlspecialchars($infos['label']) ?> (<?= htmlspecialchars($infos['unite']) ?>)</label>
            <input
                type="number"
                step="1"
                min="1"
                name="<?= $cle ?>"
                id="<?= $cle ?>"
                value="<?= htmlspecialchars($valeursActuelles[$cle] ?? $infos['defaut']) ?>"
                required
            >
        <?php endforeach; ?>

        <button type="submit">Enregistrer les paramètres</button>
    </form>

    <a href="dashboard.php" class="btn-secondaire">Retour au dashboard</a>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
