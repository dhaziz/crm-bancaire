<?php
/**
 * Permet au Directeur (Admin) d'ajouter un nouvel agent de support à
 * l'équipe, et de voir la liste de tous les agents existants.
 * 
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/AdminController.php';
require_once __DIR__ . '/../../includes/csrf.php';

// Seul l'Admin peut accéder à cette page
AuthController::verifierRole('admin');

$adminController = new AdminController();
$message = '';

// la page (même le formulaire Désactiver/Réactiver plus bas), ce qui
// provoquait des "Undefined array key" (nom, prenom, email, mot_de_passe
// n'existent pas dans CE formulaire-là). On vérifie maintenant un champ
// caché précis ("form_agent") pour être sûr que c'est bien LE formulaire
// d'ajout qui a été soumis, et pas un autre.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_agent'])) {
    //  SÉCURITÉ (AJOUT) : ce formulaire n'avait ENCORE AUCUNE protection
    // CSRF (contrairement aux autres formulaires du site). On la rajoute
    // ici, besh (pour) qu'un lien piégé externe ne puisse pas créer des
    // faux comptes agents à l'insu de l'admin.
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $email = $_POST['email'];
    $motDePasse = $_POST['mot_de_passe'];

    // Le hachage du mot de passe se fait DANS Agent::create() (voir le
    // modèle) : cette page n'a pas à s'en soucier, elle transmet juste
    // le mot de passe tel que tapé par l'admin.
    $succes = $adminController->ajouterAgent($nom, $prenom, $email, $motDePasse);
    $message = $succes ? "Agent ajouté avec succès." : $adminController->getDerniereErreur();
}

// Traitement du bouton Désactiver / Réactiver (formulaire séparé, POST aussi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_agent_id'])) {
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    $agentId = $_POST['toggle_agent_id'];
    if (($_POST['action_toggle'] ?? '') === 'desactiver') {
        $succes = $adminController->supprimerAgent($agentId); // désactive (voir AdminController)
        $message = $succes ? "Agent désactivé." : "Erreur lors de la désactivation.";
    } else {
        $succes = $adminController->reactiverAgent($agentId);
        $message = $succes ? "Agent réactivé." : "Erreur lors de la réactivation.";
    }
}

$agents = $adminController->getAgents();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des agents - CRM Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Gestion des agents</h2>

    <?php if ($message): ?>
        <p class="message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <h3>Ajouter un agent</h3>
    <form method="POST" action="" class="form-reclamation">
        <?= csrf_field() /* jeton anti-CSRF, invisible pour l'utilisateur */ ?>
        <input type="hidden" name="form_agent" value="1">
        <label>Nom</label>
        <input type="text" name="nom" required>

        <label>Prénom</label>
        <input type="text" name="prenom" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Mot de passe</label>
        <input type="password" name="mot_de_passe" required>

        <button type="submit">Ajouter</button>
    </form>

    <h3>Liste des agents</h3>
    <?php if (empty($agents)): ?>
        <p>Aucun agent enregistré.</p>
    <?php else: ?>
        <table class="table-reclamations">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($agents as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['nom']) ?></td>
                        <td><?= htmlspecialchars($a['prenom']) ?></td>
                        <td><?= htmlspecialchars($a['email']) ?></td>
                        <td><?= ((int) $a['actif'] === 1) ? 'Actif' : 'Désactivé' ?></td>
                        <td>
                            <form method="POST" action="" style="display:inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="toggle_agent_id" value="<?= (int) $a['id'] ?>">
                                <?php if ((int) $a['actif'] === 1): ?>
                                    <input type="hidden" name="action_toggle" value="desactiver">
                                    <button type="submit" class="btn-secondaire">Désactiver</button>
                                <?php else: ?>
                                    <input type="hidden" name="action_toggle" value="reactiver">
                                    <button type="submit">Réactiver</button>
                                <?php endif; ?>
                            </form>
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