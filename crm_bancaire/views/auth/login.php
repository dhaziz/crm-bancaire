<?php
/**
 * =====================================================================
 * PAGE DE CONNEXION (login.php)
 * =====================================================================
 * Cette page affiche juste le FORMULAIRE. Elle n'essaie jamais de vérifier
 * elle-même l'email/mot de passe : le formulaire envoie ses données vers
 * index.php (action="/tpphp/crm_bancaire/index.php"), et c'est LUI qui
 * appelle AuthController::login() pour faire la vraie vérification.
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Helper CSRF : génère/fournit le jeton de sécurité à insérer dans le
// formulaire (voir includes/csrf.php pour l'explication complète du "pourquoi").
require_once __DIR__ . '/../../includes/csrf.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Zitouna Banque</title>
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

        body::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: rgba(10, 92, 54, 0.03);
            top: -150px;
            left: -150px;
            z-index: 0;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            padding: 40px 35px;
            border-radius: 24px;
            box-shadow: 0 15px 35px rgba(10, 92, 54, 0.08);
            border: 1px solid rgba(197, 160, 89, 0.15);
            text-align: center;
            z-index: 10;
            animation: cardAppear 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(30px);
        }

        .logo-wrapper {
            margin-bottom: 25px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .logo-img {
            max-width: 180px;
            height: auto;
            object-fit: contain;
            animation: fadeInUp 0.8s ease forwards;
            opacity: 0;
        }

        .welcome-title {
            color: #0A5C36;
            font-size: 1.5rem;
            font-weight: 600;
            margin-top: 10px;
            margin-bottom: 6px;
            letter-spacing: -0.5px;
            animation: fadeInUp 0.8s ease forwards;
            animation-delay: 0.2s;
            opacity: 0;
        }

        .welcome-subtitle {
            color: #C5A059;
            font-size: 0.9rem;
            font-weight: 400;
            margin-bottom: 30px;
            animation: fadeInUp 0.8s ease forwards;
            animation-delay: 0.4s;
            opacity: 0;
        }

        .form-group {
            margin-bottom: 22px;
            text-align: left;
            position: relative;
            animation: fadeInUp 0.8s ease forwards;
            animation-delay: 0.5s;
            opacity: 0;
        }

        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 8px;
            transition: color 0.3s ease;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px;
            font-size: 0.95rem;
            background-color: #f7fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            color: #2d3748;
            outline: none;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            background-color: #ffffff;
            border-color: #0A5C36;
            box-shadow: 0 0 0 4px rgba(10, 92, 54, 0.08);
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #0A5C36 0%, #074327 100%);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(10, 92, 54, 0.2);
            margin-top: 10px;
            animation: fadeInUp 0.8s ease forwards;
            animation-delay: 0.6s;
            opacity: 0;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(10, 92, 54, 0.3);
            background: linear-gradient(135deg, #0d7042 0%, #0A5C36 100%);
            border-bottom: 2px solid #C5A059;
        }

        /* --- ZONE NOUVEAU COMPTE & A PROPOS --- */
        .links-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 25px;
            align-items: center;
            animation: fadeInUp 0.8s ease forwards;
            animation-delay: 0.7s;
            opacity: 0;
        }

        .register-link {
            font-size: 0.9rem;
            color: #718096;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .register-link strong {
            color: #0A5C36;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .register-link:hover strong {
            color: #C5A059; /* Devient doré au survol */
            text-decoration: underline;
        }

        .about-link {
            font-size: 0.85rem;
            color: #0A5C36;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            background-color: rgba(10, 92, 54, 0.05);
            transition: all 0.3s ease;
        }

        .about-link:hover {
            background-color: rgba(197, 160, 89, 0.15);
            color: #C5A059;
            transform: translateY(-1px);
        }

        .error-alert {
            background-color: #fff5f5;
            border-left: 4px solid #feb2b2;
            color: #c53030;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            text-align: left;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes cardAppear { to { opacity: 1; transform: translateY(0); } }
        @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }
    </style>
</head>
<body>

    <div class="login-container">
        
        <div class="logo-wrapper">
            <img class="logo-img" src="../../assets/images/logo_zitouna.webp" alt="Logo Banque Zitouna">
        </div>

        <h2 class="welcome-title">Bienvenue à la Banque Zitouna</h2>
        <p class="welcome-subtitle">La Banque Zitouna, toujours à votre service.</p>

        <?php if (isset($_SESSION['erreur_login'])): ?>
            <!-- Si index.php a stocké un message d'erreur (mauvais email/mdp),
                 on l'affiche UNE SEULE FOIS ici, puis on le supprime direct
                 avec unset() : besh (pour) que le message ne reste pas
                 affiché pour toujours si on recharge la page après. -->
            <div class="error-alert">
                <strong>Erreur :</strong> <?= htmlspecialchars($_SESSION['erreur_login']); ?>
                <?php unset($_SESSION['erreur_login']); ?>
            </div>
        <?php endif; ?>

        <!-- Le formulaire envoie ses données vers index.php (voir plus haut) -->
        <form action="/tpphp/crm_bancaire/index.php" method="POST">
            <?= csrf_field() /* jeton anti-CSRF invisible : sans lui, index.php refuse la requête */ ?>
            <div class="form-group" style="transform: translateY(15px);">
                <label class="form-label" for="email">Adresse Email</label>
                <input class="form-input" type="email" id="email" name="email" placeholder="exemple@banque.com" required autocomplete="email">
            </div>

            <div class="form-group" style="transform: translateY(15px);">
                <label class="form-label" for="mot_de_passe">Mot de passe</label>
                <input class="form-input" type="password" id="mot_de_passe" name="mot_de_passe" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-submit" style="transform: translateY(15px);">
                Se connecter
            </button>
        </form>

        <div class="links-container" style="transform: translateY(15px);">
            <!-- Bouton vers la page d'inscription -->
            <a href="register.php" class="register-link">
                Nouveau client ? <strong>Créer un compte</strong>
            </a>

            <!-- Lien "À propos" vers le site officiel Banque Zitouna -->
            <a href="https://www.banquezitouna.com/fr/particuliers" target="_blank" rel="noopener noreferrer" class="about-link">
                ℹ️ À propos : Particuliers | Banque Zitouna
            </a>
        </div>
    </div>

</body>
</html>