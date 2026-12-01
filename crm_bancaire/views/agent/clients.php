<?php
/**
 
 * ⭐ NOUVELLE PAGE : permet à un Agent ou à l'Admin de retrouver un
 * client et d'effectuer un dépôt ou un retrait EN SON NOM (typiquement :
 * le client se présente physiquement au guichet avec de l'argent, ou
 * vient retirer des espèces).
 *
 * Rappel du fonctionnement du solde dans le projet :
 * - À la création d'un compte (register.php), le solde démarre à 0.
 * - Le solde n'évolue plus JAMAIS tout seul : il ne bouge que suite à un
 *   vrai dépôt ou un vrai retrait, fait soit par le client lui-même
 *   (espace client -> operations.php), soit ici par un agent/admin.
 * 
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Sécurité : accessible aux Agents ET à l'Admin (comme le reste de
// l'espace agent). AgentController vérifie déjà ce rôle dans son
// constructeur, mais on double la vérification ici pour rediriger
// proprement plutôt que d'afficher juste un message d'erreur brut.
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['agent', 'admin'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AgentController.php';
require_once __DIR__ . '/../../includes/csrf.php';

$agentController = new AgentController();
$jetonCsrf = csrf_token();
$message = '';
$status = '';

// ⭐ AJOUT : contiendra les infos du reçu à afficher/imprimer juste après
// une opération réussie (null tant qu'aucune opération n'a été validée).
$recu = null;

// ==========================================================================
// TRAITEMENT DU FORMULAIRE (dépôt ou retrait)
// ==========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    $clientId = intval($_POST['client_id'] ?? 0);
    $montant  = floatval($_POST['montant'] ?? 0);
    $type     = $_POST['type_operation'] ?? '';

    if ($clientId <= 0 || $montant <= 0 || !in_array($type, ['depot', 'retrait'])) {
        $message = "Merci de choisir un client et un montant valide (> 0).";
        $status = "error";
    } else {
        // On récupère les infos du client AVANT l'opération, besh (pour)
        // pouvoir afficher son nom sur le reçu même si quelque chose
        // tourne mal ensuite.
        $clientConcerne = $agentController->getClientById($clientId);

        if ($type === 'depot') {
            $succes = $agentController->effectuerDepotPourClient($clientId, $montant);
            $libelle = "dépôt";
        } else {
            $succes = $agentController->effectuerRetraitPourClient($clientId, $montant);
            $libelle = "retrait";
        }

        if ($succes) {
            $message = "Opération réussie : $libelle de " . number_format($montant, 2) . " TND effectué.";
            $status = "success";

            // ⭐ AJOUT : on prépare le reçu. Le solde affiché est relu
            // juste après l'opération, donc déjà à jour.
            $recu = [
                'type'          => $type,
                'libelle'       => $libelle,
                'montant'       => $montant,
                'client_nom'    => $clientConcerne['nom'] ?? '',
                'client_prenom' => $clientConcerne['prenom'] ?? '',
                'client_email'  => $clientConcerne['email'] ?? '',
                'nouveau_solde' => $agentController->getClientById($clientId)['solde'] ?? null,
                'operateur'     => trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')),
                'operateur_role'=> $_SESSION['role'] === 'admin' ? 'Administrateur' : 'Agent',
                'date'          => date('d/m/Y H:i'),
                'reference'     => 'RCU-' . date('YmdHis') . '-' . $clientId,
            ];
        } else {
            // ⭐ AJOUT : message précis (plafond dépassé, solde insuffisant,
            // client introuvable...) au lieu d'un message générique.
            $message = $agentController->getDerniereErreur();
            $status = "error";
        }
    }
}

// Liste à jour des clients (après traitement, besh (pour) voir le solde
// mis à jour tout de suite sans recharger une deuxième fois).
$clients = $agentController->getAllClients();

// Lien "retour dashboard" différent selon le rôle connecté (agent vs admin)
$roleActuel = $_SESSION['role'];
$lienRetour = $roleActuel === 'admin' ? '../admin/dashboard.php' : 'dashboard_agent.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Comptes clients - CRM Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        /* ⭐ AJOUT : à l'impression, on ne montre QUE le reçu (#recu-a-imprimer),
           tout le reste de la page (menu, formulaire, tableau...) est masqué. */
        @media print {
            body * {
                visibility: hidden;
            }
            #recu-a-imprimer, #recu-a-imprimer * {
                visibility: visible;
            }
            #recu-a-imprimer {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>Comptes clients — Dépôt / Retrait</h2>

    <?php if ($message): ?>
        <p class="message" style="<?= $status === 'error' ? 'color:#c0392b;background:#fdecea;' : '' ?> padding:10px; border-radius:6px; margin-bottom:15px;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($recu): ?>
        <!-- ⭐ AJOUT : REÇU DE L'OPÉRATION, à remettre au client -->
        <div id="recu-a-imprimer" style="background:#fff; border:1px solid #E2E8F0; border-radius:8px; padding:1.5rem; max-width:420px; margin:0 0 1.5rem 0; font-family: monospace;">
            <h3 style="text-align:center; margin-top:0;">Reçu d'opération</h3>
            <p style="text-align:center; color:#555; margin-top:-0.5rem;">Zitouna Banque</p>
            <hr>
            <p><strong>Référence :</strong> <?= htmlspecialchars($recu['reference']) ?></p>
            <p><strong>Date :</strong> <?= htmlspecialchars($recu['date']) ?></p>
            <p><strong>Opération :</strong> <?= $recu['type'] === 'depot' ? 'Dépôt' : 'Retrait' ?></p>
            <p><strong>Client :</strong> <?= htmlspecialchars($recu['client_prenom']) . ' ' . htmlspecialchars($recu['client_nom']) ?></p>
            <p><strong>Email :</strong> <?= htmlspecialchars($recu['client_email']) ?></p>
            <hr>
            <p style="font-size:1.2em;"><strong>Montant :</strong> <?= number_format($recu['montant'], 2) ?> TND</p>
            <p><strong>Nouveau solde :</strong> <?= $recu['nouveau_solde'] !== null ? number_format($recu['nouveau_solde'], 2) . ' TND' : 'N/A' ?></p>
            <hr>
            <p style="color:#555;"><strong>Effectué par :</strong> <?= htmlspecialchars($recu['operateur']) ?> (<?= htmlspecialchars($recu['operateur_role']) ?>)</p>
            <p style="text-align:center; color:#999; font-size:0.85em; margin-bottom:0;">Merci de votre confiance.</p>
        </div>
        <button type="button" class="no-print" onclick="window.print()" style="margin-bottom:1.5rem; padding:0.6rem 1.2rem; background-color:#0A5C36; color:white; border:none; border-radius:6px; cursor:pointer;">
            🖨️ Imprimer le reçu
        </button>
    <?php endif; ?>

    <h3>Effectuer une opération</h3>
    <form method="POST" action="" class="form-reclamation">
        <?= csrf_field() ?>

        <label for="client_id">Client</label>
        <select name="client_id" id="client_id" required>
            <option value="">-- Choisir un client --</option>
            <?php foreach ($clients as $c): ?>
                <option value="<?= (int)$c['id'] ?>">
                    <?= htmlspecialchars($c['nom'] . ' ' . $c['prenom'] . ' (' . $c['email'] . ') — Solde actuel : ' . number_format($c['solde'], 2) . ' TND') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="montant">Montant (TND)</label>
        <input type="number" step="0.01" min="0.01" name="montant" id="montant" required placeholder="Ex: 100.00">

        <label for="type_operation">Type d'opération</label>
        <select name="type_operation" id="type_operation" required>
            <option value="depot">Dépôt</option>
            <option value="retrait">Retrait</option>
        </select>

        <button type="submit">Valider l'opération</button>
    </form>

    <h3>Liste des clients</h3>
    <?php if (empty($clients)): ?>
        <p>Aucun client enregistré.</p>
    <?php else: ?>
        <input type="text" id="recherche-client" placeholder="🔎 Rechercher un client (nom, prénom, email)..."
               style="width:100%; max-width:400px; padding:0.6rem; margin-bottom:1rem; border:1px solid #CBD5E0; border-radius:6px; box-sizing:border-box;"
               onkeyup="filtrerClients()">
        <table class="table-reclamations" id="table-clients">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Solde actuel</th>
                    <th>Historique</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['nom']) ?></td>
                        <td><?= htmlspecialchars($c['prenom']) ?></td>
                        <td><?= htmlspecialchars($c['email']) ?></td>
                        <td><?= number_format($c['solde'], 2) ?> TND</td>
                        <td><a href="historique_client.php?id=<?= (int)$c['id'] ?>" class="btn-secondaire">Voir</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <script>
            // ⭐ AJOUT : filtre instantané (côté navigateur, pas de rechargement)
            // sur le nom, prénom et email affichés dans le tableau.
            function filtrerClients() {
                const recherche = document.getElementById('recherche-client').value.toLowerCase();
                const lignes = document.querySelectorAll('#table-clients tbody tr');
                lignes.forEach(function (ligne) {
                    const texte = ligne.textContent.toLowerCase();
                    ligne.style.display = texte.includes(recherche) ? '' : 'none';
                });
            }
        </script>
    <?php endif; ?>

    <a href="<?= $lienRetour ?>" class="btn-secondaire">Retour au dashboard</a>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
