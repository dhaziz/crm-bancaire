<?php
/**
 * =====================================================================
 * PAGE "DÉCLARER UNE RÉCLAMATION" (espace client)
 * =====================================================================
 * Le client remplit un formulaire (type de problème, description,
 * identifiant bancaire, photo optionnelle) -> ça crée une nouvelle ligne
 * dans la table `reclamations` avec le statut 'en_attente', prête à être
 * prise en charge par un agent.
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Sécurité d'accès : seul un client connecté peut accéder à cette page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'client') {
    header('Location: ../auth/login.php');
    exit();
}

// 2. Inclusions
// ⚠️ CORRECTION : avant, cette page se connectait elle-même à la base avec
// des identifiants codés en dur (root / mot de passe vide), et allait chercher
// une propriété privée du contrôleur avec ReflectionProperty pour contourner
// l'encapsulation. C'était fragile et cassait le principe du MVC (la vue ne
// doit jamais parler directement à la base de données).
// Maintenant, on utilise simplement le modèle Reclamation, comme partout ailleurs.
require_once __DIR__ . '/../../controllers/ClientController.php';
require_once __DIR__ . '/../../models/Reclamation.php';
require_once __DIR__ . '/../../includes/csrf.php';

$clientController = new ClientController();
$idClient = intval($_SESSION['user_id']);

$messageSucces = "";
$messageErreur = "";

// 3. Traitement du formulaire de réclamation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 🔒 SÉCURITÉ (AJOUT) : vérifie le jeton CSRF avant tout traitement
    csrf_verifier_ou_bloquer($_POST['csrf_token'] ?? null);

    $type = $_POST['type'] ?? '';
    $description = $_POST['description'] ?? '';
    $identifiant_bancaire = trim($_POST['identifiant_bancaire'] ?? ''); // RIP, compte ou CIN
    $captureNom = null;

    if (!empty($type) && !empty($description) && !empty($identifiant_bancaire)) {

        // --- TRAITEMENT DU FICHIER (PHOTO DE LA CARTE OU CAPTURE D'ÉCRAN) ---
        if (isset($_FILES['piece_jointe']) && $_FILES['piece_jointe']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['piece_jointe']['tmp_name'];
            $fileName = $_FILES['piece_jointe']['name'];
            $fileSize = $_FILES['piece_jointe']['size'];

            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

            // Association extension -> type MIME réel attendu
            $mimesAutorises = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
            ];

            // ⚠️ CORRECTION : avant, on vérifiait uniquement l'extension du fichier
            // (ex: "virus.php.jpg" aurait été accepté car elle se termine par .jpg).
            // On vérifie maintenant aussi le VRAI type du contenu du fichier avec
            // finfo_file(), qui regarde les premiers octets du fichier (signature),
            // et pas simplement son nom. Cela empêche de déguiser un fichier dangereux
            // en image.
            $typeMimeReel = null;
            if (is_uploaded_file($fileTmpPath)) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $typeMimeReel = finfo_file($finfo, $fileTmpPath);
                finfo_close($finfo);
            }

            if (!in_array($fileExtension, $allowedExtensions)) {
                $messageErreur = "Format d'image non autorisé. Formats acceptés : JPG, JPEG, PNG, WEBP.";
            } elseif ($typeMimeReel !== ($mimesAutorises[$fileExtension] ?? null)) {
                $messageErreur = "Le fichier envoyé n'est pas une image valide.";
            } elseif ($fileSize > 5 * 1024 * 1024) { // Limite 5 Mo
                $messageErreur = "L'image est trop lourde. Taille maximale : 5 Mo.";
            } else {
                // Dossier de destination pour sauvegarder les images
                $uploadDir = __DIR__ . '/../../uploads/reclamations/';

                // Créer le dossier s'il n'existe pas.
                // ⚠️ CORRECTION : 0777 donnait les droits d'écriture/exécution à TOUT
                // LE MONDE sur le serveur. 0755 (lecture/exécution pour tous, écriture
                // seulement pour le propriétaire) est largement suffisant et plus sûr.
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                // Nom unique et aléatoire : on ne garde jamais le nom original envoyé
                // par l'utilisateur (évite l'injection de caractères spéciaux ou de
                // chemins dans le nom de fichier).
                $captureNom = 'rec_' . time() . '_' . uniqid() . '.' . $fileExtension;
                $destPath = $uploadDir . $captureNom;

                if (!move_uploaded_file($fileTmpPath, $destPath)) {
                    $messageErreur = "Erreur lors du téléchargement de la photo.";
                }
            }
        }

        // Si aucune erreur sur l'image, on enregistre la réclamation
        if (empty($messageErreur)) {
            try {
                // On préfixe la description avec l'identifiant bancaire fourni
                // par le client, besh (pour) que l'agent qui traite le dossier
                // voie tout de suite à quel compte ça correspond, sans avoir
                // à chercher ailleurs.
                $descriptionFinale = "[Identifiant Client (RIP/CIN/Compte) : " . $identifiant_bancaire . "] " . $description;

                // On passe désormais par le modèle Reclamation (requête préparée,
                // encapsulée, réutilisable) au lieu d'écrire du SQL directement ici.
                $reclamationModel = new Reclamation();
                $resultat = $reclamationModel->create($idClient, $type, $descriptionFinale, $captureNom);

                if ($resultat) {
                    $messageSucces = "Votre réclamation a été enregistrée avec succès !";
                } else {
                    $messageErreur = "Une erreur est survenue lors de l'enregistrement.";
                }
            } catch (Exception $e) {
                // ⚠️ CORRECTION : on n'affiche plus $e->getMessage() à l'utilisateur
                // (cela révélait la structure de la base de données). On enregistre
                // l'erreur dans les logs serveur pour le développeur, et on montre
                // un message générique au client.
                error_log('Erreur création réclamation : ' . $e->getMessage());
                $messageErreur = "Une erreur système est survenue. Merci de réessayer plus tard.";
            }
        }
    } else {
        $messageErreur = "Veuillez remplir tous les champs obligatoires.";
    }
}

// 4. Récupération des cartes pour l'affichage informatif
$cartes = $clientController->getCartes();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Déclarer un problème - Zitouna Banque</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="dashboard" style="max-width: 600px; margin: 2rem auto;">
    <h2>Déclarer un problème / Réclamation 📝</h2>
    <p style="color: #718096; margin-bottom: 1.5rem;">Notre équipe prendra en charge votre demande dans les plus brefs délais.</p>

    <?php if (!empty($messageSucces)): ?>
        <div style="background-color: #C6F6D5; color: #22543D; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
            <?= htmlspecialchars($messageSucces) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($messageErreur)): ?>
        <div style="background-color: #FED7D7; color: #742A2A; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
            <?= htmlspecialchars($messageErreur) ?>
        </div>
    <?php endif; ?>

    <!-- N'OUBLIE PAS enctype="multipart/form-data" -->
    <form action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" method="POST" enctype="multipart/form-data" style="background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #E2E8F0;">

        <?= csrf_field() /* jeton anti-CSRF, invisible pour l'utilisateur */ ?>

        <!-- Type de réclamation -->
        <div style="margin-bottom: 1.2rem;">
            <label for="type" style="display: block; font-weight: 600; margin-bottom: 0.5rem; color: #2D3748;">Type de réclamation :</label>
            <select name="type" id="type" required style="width: 100%; padding: 0.75rem; border: 1px solid #CBD5E0; border-radius: 6px; font-size: 1rem;">
                <option value="">-- Choisir un type --</option>
                <option value="carte_bloquee">Problème de Carte Bloquée</option>
                <option value="virement_echoue">Virement Échoué</option>
                <option value="virement_echoue">Double débit </option>
                <option value="virement_echoue">Chèque rejeté </option>
                <option value="debit_erronne">Débit Erroné / Injustifié</option>
                <option value="autre">Autre problème</option>
            </select>
        </div>

        <!-- Informations sur les cartes possédées -->
        <div style="margin-bottom: 1.2rem;">
            <label style="display: block; font-weight: 600; margin-bottom: 0.5rem; color: #2D3748;">Vos cartes actives :</label>
            <select disabled style="width: 100%; padding: 0.75rem; border: 1px solid #CBD5E0; border-radius: 6px; font-size: 1rem; background-color: #EDF2F7; color: #4A5568;">
                <?php if (!empty($cartes)): ?>
                    <?php foreach ($cartes as $carte): ?>
                        <option>Mastercard (**** **** **** <?= htmlspecialchars(substr($carte['numero_carte'], -4)) ?>) - Status: <?= htmlspecialchars($carte['statut']) ?></option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option>Aucune carte associée à ce compte</option>
                <?php endif; ?>
            </select>
        </div>

        <!-- Saisie Obligatoire du Numéro de Compte / RIP / CIN -->
        <div style="margin-bottom: 1.2rem;">
            <label for="identifiant_bancaire" style="display: block; font-weight: 600; margin-bottom: 0.5rem; color: #2D3748;">
                Numéro de compte, RIP ou CIN obligatoire :
            </label>
            <input type="text" name="identifiant_bancaire" id="identifiant_bancaire" required 
                   placeholder="Ex: 23000XXXXXXXXX ou CIN 07XXXXXX" 
                   style="width: 100%; padding: 0.75rem; border: 1px solid #CBD5E0; border-radius: 6px; font-size: 1rem; box-sizing: border-box;">
        </div>

        <!-- Description -->
        <div style="margin-bottom: 1.2rem;">
            <label for="description" style="display: block; font-weight: 600; margin-bottom: 0.5rem; color: #2D3748;">Description détaillée :</label>
            <textarea name="description" id="description" rows="4" required placeholder="Expliquez ici votre problème avec précision..." style="width: 100%; padding: 0.75rem; border: 1px solid #CBD5E0; border-radius: 6px; font-family: inherit; font-size: 1rem; box-sizing: border-box;"></textarea>
        </div>

        <!-- PHOTO DE LA CARTE OU CAPTURE D'ÉCRAN -->
        <div style="margin-bottom: 1.5rem;">
            <label for="piece_jointe" style="display: block; font-weight: 600; margin-bottom: 0.5rem; color: #2D3748;">
                Photo de votre carte ou Capture d'écran (Optionnel) :
            </label>
            <input type="file" name="piece_jointe" id="piece_jointe" accept="image/*" 
                   style="width: 100%; padding: 0.5rem; border: 1px dashed #CBD5E0; border-radius: 6px; background-color: #F7FAFC; box-sizing: border-box;">
            <small style="color: #718096; display: block; margin-top: 0.3rem;">Formats acceptés : JPG, PNG, WEBP (Max : 5 Mo)</small>
        </div>

        <button type="submit" style="width: 100%; padding: 0.8rem; border: none; font-size: 1rem; cursor: pointer; background-color: #0A5C36; color: white; font-weight: bold; border-radius: 6px;">
            Soumettre la déclaration
        </button>
    </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

</body>
</html>
