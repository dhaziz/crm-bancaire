<?php
/**
 * =====================================================================
 * PAGE D'INSCRIPTION CLIENT (register.php)
 * =====================================================================
 * C'est ici qu'un NOUVEAU client crée son compte tout seul (self-service,
 * sans passer par un agent). Contrairement au login, cette page traite
 * ELLE-MÊME le formulaire (pas besoin de passer par index.php), parce que
 * c'est une logique différente : créer une ligne au lieu de juste vérifier.
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Inclusion de la configuration (fournit $pdo, la connexion à la BDD)
// + du helper CSRF (protection contre les formulaires piégés)
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';

$message = "";
$status = "";

// Traitement de l'inscription : ce bloc ne s'exécute QUE quand le
// formulaire est réellement soumis (méthode POST), jamais au premier
// affichage de la page (qui arrive en GET).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 🔒 SÉCURITÉ (AJOUT) : vérifie le jeton CSRF AVANT tout traitement,
    // besh (pour) être sûr que le formulaire vient bien de cette page,
    // et pas d'un site externe qui essaierait de créer des comptes en masse.
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    // On récupère et nettoie (trim = enlève les espaces en trop) chaque champ
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $password = $_POST['mot_de_passe']; // pas de trim() ici : un espace pourrait faire partie du mot de passe voulu
    $num_carte = trim($_POST['num_carte']);
    $cin = preg_replace('/\s+/', '', trim($_POST['cin'] ?? '')); // CIN tunisien = 8 chiffres

    // Validation du format de la carte bancaire (16 chiffres) : on enlève
    // d'abord les espaces que l'utilisateur a pu taper (ex: "4000 1234 5678 9010")
    $num_carte_propre = str_replace(' ', '', $num_carte);

    // preg_match = vérifie que la chaîne correspond EXACTEMENT au motif :
    // ^ = début, [0-9]{16} = exactement 16 chiffres, $ = fin. Si autre chose
    // (lettres, trop court, trop long) -> refusé.
    if (!preg_match('/^[0-9]{8}$/', $cin)) {
        $message = "CIN invalide. Il doit contenir exactement 8 chiffres.";
        $status = "error";
    } elseif (!preg_match('/^[0-9]{16}$/', $num_carte_propre)) {
        $message = "Numéro de carte bancaire invalide. Il doit contenir exactement 16 chiffres.";
        $status = "error";
    } else {
        try {
            // ⚠️ CORRECTION : avant, cette page ouvrait sa propre connexion PDO
            // avec des identifiants codés en dur (root / mot de passe vide) si
            // $pdo n'existait pas. Danger : identifiants dupliqués partout dans
            // le code = plus dur à maintenir, et risque d'oublier de les changer
            // un jour. On utilise maintenant TOUJOURS la connexion centralisée
            // définie dans config/database.php (une seule source de vérité).
            global $pdo;
            $db = $pdo;

            // 2. Vérification qu'aucun client n'existe déjà avec cet email OU
            // cette carte (évite les doublons). "OR" = un seul des deux suffit
            // pour bloquer l'inscription.
            $stmt = $db->prepare("SELECT id FROM client WHERE email = ? OR num_carte = ? OR cin = ?");
            $stmt->execute([$email, $num_carte_propre, $cin]);

            if ($stmt->fetch()) {
                $message = "Un client avec cet email, ce CIN ou ce numéro de carte existe déjà.";
                $status = "error";
            } else {
                // Hachage sécurisé du mot de passe : JAMAIS stocké en clair
                // (kifma (comme) expliqué dans models/Client.php).
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                // ✅ CORRECTION : un compte fraîchement créé n'a aucune raison
                // de démarrer avec de l'argent "offert". Le solde réel d'un
                // client provient uniquement de ses dépôts (ou d'un versement
                // fait par un agent/admin), jamais d'une valeur arbitraire
                // fixée au moment de l'inscription.
                $solde_initial = 0.00;

                // 3. Création du compte client
                // NOTE IMPORTANTE (limite à connaître) : le numéro de carte
                // saisi ici n'est PAS vérifié auprès d'un vrai système
                // bancaire (pas de rapprochement avec une carte réellement
                // émise, pas d'OTP/SMS de confirmation). Dans une vraie
                // banque, ce type d'auto-inscription devrait obligatoirement
                // passer par une vérification d'identité plus forte (SMS/OTP
                // envoyé au numéro connu du client, vérification en agence,
                // etc.), sinon rien n'empêche quelqu'un de saisir le numéro
                // de carte d'une autre personne pour usurper son identité.
                // Client + carte créés ensemble dans UNE transaction SQL : soit les
                // deux lignes existent, soit aucune (pas de client sans carte).
                $db->beginTransaction();
                $insert = $db->prepare("INSERT INTO client (nom, prenom, email, cin, mot_de_passe, num_carte, solde) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $insert->execute([$nom, $prenom, $email, $cin, $hashed_password, $num_carte_propre, $solde_initial]);
                $nouveauClientId = $db->lastInsertId();

                // CORRECTION : avant, la carte n'était PAS ajoutée dans la table
                // `cartes`, donc le dashboard affichait "Aucune carte enregistrée".
                $insertCarte = $db->prepare("INSERT INTO cartes (client_id, numero_carte, statut) VALUES (?, ?, 'active')");
                $insertCarte->execute([$nouveauClientId, $num_carte_propre]);
                $db->commit();

                // ✅ CORRECTION : plus aucune transaction "dépôt" fictive n'est
                // créée à l'inscription, puisqu'aucun argent n'a réellement
                // été déposé. L'historique (table `transactions`) ne doit
                // contenir que de vrais dépôts/retraits effectués ensuite par
                // le client (ou par un agent/admin en son nom).

                $message = "Votre compte client a été créé avec succès (solde initial : 0 DT). Vous pouvez maintenant vous connecter et effectuer un dépôt.";
                $status = "success";
            }
        } catch (PDOException $e) {
            if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
            // ⚠️ CORRECTION : on n'affiche plus $e->getMessage() à l'utilisateur
            // (cela révélait la structure de la base de données, utile pour un
            // attaquant). On journalise l'erreur côté serveur et on montre un
            // message générique au client.
            error_log('Erreur inscription client : ' . $e->getMessage());
            $message = "Une erreur est survenue lors de l'inscription. Merci de réessayer plus tard.";
            $status = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte Client - Zitouna Banque</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top right, #f4fbf7 0%, #e8f5ee 100%);
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        .register-container {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            padding: 35px 30px;
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(10, 92, 54, 0.08);
            border: 1px solid rgba(197, 160, 89, 0.15);
            text-align: center;
            z-index: 10;
            animation: cardAppear 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .logo-img {
            max-width: 140px;
            height: auto;
            margin-bottom: 15px;
        }

        .title {
            color: #0A5C36;
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .subtitle {
            color: #C5A059;
            font-size: 0.85rem;
            margin-bottom: 25px;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-group {
            margin-bottom: 15px;
            text-align: left;
            flex: 1;
        }

        .form-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 6px;
        }

        .form-input {
            width: 100%;
            padding: 12px 14px;
            font-size: 0.9rem;
            background-color: #f7fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            outline: none;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            background-color: #ffffff;
            border-color: #0A5C36;
            box-shadow: 0 0 0 3px rgba(10, 92, 54, 0.08);
        }

        .btn-submit {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #0A5C36 0%, #074327 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(10, 92, 54, 0.25);
            border-bottom: 2px solid #C5A059;
        }

        .back-link {
            display: inline-block;
            margin-top: 20px;
            font-size: 0.85rem;
            color: #718096;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .back-link:hover {
            color: #0A5C36;
            text-decoration: underline;
        }

        .alert {
            padding: 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            text-align: left;
        }
        .alert-error {
            background-color: #fff5f5;
            border-left: 4px solid #feb2b2;
            color: #c53030;
        }
        .alert-success {
            background-color: #f0fff4;
            border-left: 4px solid #9ae6b4;
            color: #22543d;
        }

        @keyframes cardAppear { to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <div class="register-container">
        <img class="logo-img" src="<?= BASE_URL ?>assets/images/logo_zitouna.webp" alt="Logo Banque Zitouna">
        
        <h2 class="title">Devenir Client en ligne</h2>
        <p class="subtitle">Créez votre espace client sécurisé Zitouna.</p>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= htmlspecialchars($status) ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">

            <?= csrf_field() /* jeton anti-CSRF, invisible pour l'utilisateur */ ?>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="nom">Nom</label>
                    <input class="form-input" type="text" id="nom" name="nom" placeholder="Ex: Mansouri" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="prenom">Prénom</label>
                    <input class="form-input" type="text" id="prenom" name="prenom" placeholder="Ex: Karim" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Adresse Email</label>
                <input class="form-input" type="email" id="email" name="email" placeholder="votre.nom@email.com" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="mot_de_passe">Mot de passe</label>
                <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Créer un mot de passe fort" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="cin">Numéro de CIN (8 chiffres)</label>
                <input class="form-input" type="text" id="cin" name="cin" placeholder="Ex: 12345678"
                       maxlength="8" pattern="[0-9]{8}" inputmode="numeric" required>
            </div>

            <div class="form-group">
                <label class="form-label" style="color: #C5A059;" for="num_carte">Numéro de votre carte bancaire Zitouna (16 chiffres)</label>
                <input class="form-input" type="text" id="num_carte" name="num_carte" 
                       placeholder="4000 1234 5678 9010" 
                       maxlength="19" 
                       required 
                       style="border-color: rgba(197, 160, 89, 0.4);">
            </div>

            <button type="submit" class="btn-submit">
                Créer mon espace client
            </button>
        </form>

        <a href="login.php" class="back-link">
            Retour à l'écran de connexion
        </a>
    </div>

</body>
</html>
