<?php
/**

 * Page réservée à l'Admin : top clients par solde, évolution du nombre
 * de nouveaux clients par mois, et volume de dépôts/retraits par mois.
 * Les graphiques sont dessinés avec Chart.js (bibliothèque JS chargée
 * depuis un CDN), directement dans le site — pas de compte Power BI
 * externe nécessaire.
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../controllers/AdminController.php';

AuthController::verifierRole('admin');

$adminController = new AdminController();

$topClients = $adminController->getTopClients(10);
$nouveauxClientsParMois = $adminController->getNouveauxClientsParMois(12);
$transactionsParMois = $adminController->getStatsTransactionsParMois(12);

/**
 * Les données ci-dessus arrivent sous forme de tableau de lignes, ex :
 * [['mois' => '2026-03', 'nombre_nouveaux_clients' => 5], ...]
 * Mais Chart.js a besoin de 2 tableaux séparés : un pour les labels (axe X,
 * les mois) et un pour les valeurs (axe Y). On transforme donc les données
 * ici en PHP, puis on les convertit en JSON juste avant de les donner à
 * Chart.js (voir plus bas, json_encode()).
 */
$labelsMois = array_column($nouveauxClientsParMois, 'mois');
$valeursNouveauxClients = array_map('intval', array_column($nouveauxClientsParMois, 'nombre_nouveaux_clients'));

// Pour les transactions, on utilise les MÊMES mois que ci-dessus par
// simplicité (au cas où un mois a des nouveaux clients mais aucune
// transaction, ou l'inverse) : on reconstruit un tableau aligné.
$mapDepots = [];
$mapRetraits = [];
foreach ($transactionsParMois as $ligne) {
    $mapDepots[$ligne['mois']] = floatval($ligne['total_depots']);
    $mapRetraits[$ligne['mois']] = floatval($ligne['total_retraits']);
}
// On fusionne la liste des mois des 2 sources (nouveaux clients + transactions),
// besh (pour) n'oublier aucun mois qui aurait des données dans l'un ou l'autre.
$tousLesMois = array_unique(array_merge($labelsMois, array_keys($mapDepots), array_keys($mapRetraits)));
sort($tousLesMois);

$valeursDepots = [];
$valeursRetraits = [];
foreach ($tousLesMois as $mois) {
    $valeursDepots[] = $mapDepots[$mois] ?? 0;
    $valeursRetraits[] = $mapRetraits[$mois] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Analytique - Zitouna Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <!-- Chart.js : bibliothèque JS gratuite besh (pour) dessiner les graphiques -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        .grille-analytics {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        @media (max-width: 900px) {
            .grille-analytics { grid-template-columns: 1fr; }
        }
        .carte-graphique {
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            padding: 1.2rem;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        }
        .carte-graphique h3 {
            margin-bottom: 0.8rem;
            color: #0A5C36;
            font-size: 1rem;
        }
        .top-clients-table th, .top-clients-table td {
            padding: 0.6rem 0.8rem;
            text-align: left;
        }
        .top-clients-table tr:nth-child(1) td { font-weight: 700; color: #C5A059; } /* 1er du classement en doré */
    </style>
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard">
    <h2>📊 Dashboard Analytique</h2>
    <p style="color:#718096; margin-bottom: 1rem;">Vue d'ensemble mensuelle et classement des clients.</p>

    <div class="grille-analytics">

        <!-- ============================================================ -->
        <!-- GRAPHIQUE 1 : Nouveaux clients par mois -->
        <!-- ============================================================ -->
        <div class="carte-graphique">
            <h3>Nouveaux clients par mois</h3>
            <?php if (empty($valeursNouveauxClients)): ?>
                <p style="color:#888;">Pas encore assez de données (aucune inscription récente).</p>
            <?php else: ?>
                <canvas id="graphNouveauxClients"></canvas>
            <?php endif; ?>
        </div>

        <!-- ============================================================ -->
        <!-- GRAPHIQUE 2 : Dépôts vs Retraits par mois (en TND) -->
        <!-- ============================================================ -->
        <div class="carte-graphique">
            <h3>Dépôts / Retraits par mois (TND)</h3>
            <?php if (empty($tousLesMois)): ?>
                <p style="color:#888;">Pas encore de transactions enregistrées.</p>
            <?php else: ?>
                <canvas id="graphTransactions"></canvas>
            <?php endif; ?>
        </div>

    </div>

    <!-- ============================================================ -->
    <!-- TOP CLIENTS (classement par solde) -->
    <!-- ============================================================ -->
    <div class="carte-graphique" style="margin-top: 1.5rem;">
        <h3>🏆 Top clients (par solde)</h3>
        <?php if (empty($topClients)): ?>
            <p style="color:#888;">Aucun client enregistré.</p>
        <?php else: ?>
            <table class="table-reclamations top-clients-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Solde</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topClients as $index => $c): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($c['nom'] . ' ' . $c['prenom']) ?></td>
                            <td><?= htmlspecialchars($c['email']) ?></td>
                            <td><?= number_format($c['solde'], 2) ?> TND</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="actions" style="margin-top: 1.5rem;">
        <a href="dashboard.php" class="btn-secondaire">Retour au dashboard</a>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<script>
// json_encode() transforme nos tableaux PHP en tableaux JavaScript,
// besh (pour) que Chart.js (qui est du JS, pas du PHP) puisse les utiliser.
const labelsMois = <?= json_encode($tousLesMois) ?>;
const labelsMoisNouveauxClients = <?= json_encode($labelsMois) ?>;
const valeursNouveauxClients = <?= json_encode($valeursNouveauxClients) ?>;
const valeursDepots = <?= json_encode($valeursDepots) ?>;
const valeursRetraits = <?= json_encode($valeursRetraits) ?>;

// --- GRAPHIQUE 1 : Nouveaux clients par mois (barres) ---
if (document.getElementById('graphNouveauxClients')) {
    new Chart(document.getElementById('graphNouveauxClients'), {
        type: 'bar',
        data: {
            labels: labelsMoisNouveauxClients,
            datasets: [{
                label: 'Nouveaux clients',
                data: valeursNouveauxClients,
                backgroundColor: '#0A5C36'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
}

// --- GRAPHIQUE 2 : Dépôts vs Retraits par mois (lignes) ---
if (document.getElementById('graphTransactions')) {
    new Chart(document.getElementById('graphTransactions'), {
        type: 'line',
        data: {
            labels: labelsMois,
            datasets: [
                {
                    label: 'Dépôts (TND)',
                    data: valeursDepots,
                    borderColor: '#0A5C36',
                    backgroundColor: 'rgba(10, 92, 54, 0.1)',
                    fill: true,
                    tension: 0.3
                },
                {
                    label: 'Retraits (TND)',
                    data: valeursRetraits,
                    borderColor: '#C5A059',
                    backgroundColor: 'rgba(197, 160, 89, 0.1)',
                    fill: true,
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true } }
        }
    });
}
</script>

</body>
</html>
