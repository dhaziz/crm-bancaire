<?php
// Ce fichier suppose que la session est déjà démarrée (via AuthController)
$role = $_SESSION['role'] ?? '';
?>
<header class="main-header">
    <div class="header-container">
        
        <!-- ========================================== -->
        <!-- LOGO ANIMÉ ZITOUNA BANQUE (INTERACTIF)     -->
        <!-- ========================================== -->
        <div class="logo-animated" onclick="window.location.href='<?= BASE_URL ?>views/client/dashboard_client.php'">
            <div class="logo-wrapper">
                <span class="logo-main">Zitouna</span>
                <span class="logo-sub">Banque</span>
            </div>
            <div class="logo-line"></div>
        </div>

        <!-- Navigation adaptative avec liens clients corrigés -->
        <nav class="nav-links">
            <?php if ($role === 'client'): ?>
                <a href="<?= BASE_URL ?>views/client/dashboard_client.php" class="nav-item">Accueil</a>
                <a href="<?= BASE_URL ?>views/client/reclamation_client.php" class="nav-item">Déclarer</a>
                <a href="<?= BASE_URL ?>views/client/soldes_client.php" class="nav-item">Mes réclamations</a>
                <a href="<?= BASE_URL ?>views/client/operations.php" class="nav-item">Virement</a>
                <a href="<?= BASE_URL ?>views/client/historique.php" class="nav-item">Mon historique</a>

            <?php elseif ($role === 'agent'): ?>
                <a href="<?= BASE_URL ?>views/agent/dashboard_agent.php" class="nav-item">Accueil</a>
                <a href="<?= BASE_URL ?>views/agent/reclamations_agent.php" class="nav-item">Réclamations</a>
                <a href="<?= BASE_URL ?>views/agent/clients.php" class="nav-item">Comptes clients</a>

            <?php elseif ($role === 'admin'): ?>
                <a href="<?= BASE_URL ?>views/admin/dashboard.php" class="nav-item">Accueil</a>
                <a href="<?= BASE_URL ?>views/admin/utilisateurs.php" class="nav-item">Utilisateurs</a>
                <a href="<?= BASE_URL ?>views/agent/clients.php" class="nav-item">Comptes clients</a>
                <a href="<?= BASE_URL ?>views/admin/parametres.php" class="nav-item">Paramètres</a>
            <?php endif; ?>
        </nav>

        <!-- Espace utilisateur moderne -->
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr(htmlspecialchars($_SESSION['prenom'] ?? 'U'), 0, 1)) ?>
            </div>
            <span class="user-name"><?= htmlspecialchars($_SESSION['prenom'] ?? '') ?></span>
            <a href="<?= BASE_URL ?>logout.php" class="btn-logout">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Déconnexion
            </a>
        </div>
    </div>
</header>

<style>
/* --- Design global du Header --- */
.main-header {
    background: #ffffff;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    border-bottom: 3px solid var(--zitouna-gold);
    padding: 0 2rem;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.header-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    height: 75px;
}

.nav-links {
    display: flex;
    gap: 1.5rem;
    align-items: center;
}

.nav-item {
    text-decoration: none;
    color: var(--text-dark);
    font-weight: 500;
    font-size: 0.95rem;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    transition: all 0.3s ease;
}

.nav-item:hover {
    color: var(--zitouna-green);
    background-color: rgba(10, 92, 54, 0.05);
}

.user-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.user-avatar {
    width: 35px;
    height: 35px;
    background-color: var(--zitouna-green);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.9rem;
}

.user-name {
    font-weight: 600;
    color: var(--text-dark);
}

.btn-logout {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    text-decoration: none;
    color: #E53E3E;
    background: rgba(229, 62, 62, 0.08);
    padding: 0.5rem 0.9rem;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.2s ease;
}

.btn-logout:hover {
    background: #E53E3E;
    color: #ffffff;
}

/* ==========================================================================
   NOUVELLES TRANSITIONS ET EFFETS PROFESSIONNELS (SURVOL DU LOGO)
   ========================================================================== */
.logo-animated {
    display: flex;
    flex-direction: column;
    position: relative;
    cursor: pointer;
    padding: 5px 10px;
    transition: transform 0.3s cubic-bezier(0.25, 1, 0.5, 1);
}

.logo-wrapper {
    line-height: 1.1;
    transition: transform 0.3s cubic-bezier(0.25, 1, 0.5, 1);
}

/* Base "Zitouna" avec sa transition */
.logo-main {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--zitouna-green);
    letter-spacing: -0.8px;
    display: block;
    transition: color 0.3s ease, text-shadow 0.3s ease;
    
    /* Animation au chargement initial */
    opacity: 0;
    transform: translateY(-8px);
    animation: logoFadeDown 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

/* Base "Banque" avec sa transition */
.logo-sub {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--zitouna-gold);
    text-transform: uppercase;
    letter-spacing: 2px;
    display: block;
    transition: color 0.3s ease, transform 0.3s ease;
    
    /* Animation au chargement initial */
    opacity: 0;
    transform: translateY(8px);
    animation: logoFadeUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.2s forwards;
}

/* Ligne de soulignement discrète */
.logo-line {
    position: absolute;
    bottom: 0;
    left: 10px;
    width: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--zitouna-gold), var(--zitouna-green));
    transition: width 0.4s cubic-bezier(0.25, 1, 0.5, 1);
}

/* --- EFFETS INTERACTIFS LORS DU SURVOL (HOVER) --- */
.logo-animated:hover {
    /* Élargissement général très subtil */
    transform: scale(1.02);
}

.logo-animated:hover .logo-main {
    /* Le texte passe en Or et gagne une lueur douce */
    color: var(--zitouna-gold);
    text-shadow: 0 4px 12px rgba(197, 160, 89, 0.25);
}

.logo-animated:hover .logo-sub {
    /* Le sous-titre passe au vert et se décale légèrement vers la droite */
    color: var(--zitouna-green);
    transform: translateX(3px);
}

.logo-animated:hover .logo-line {
    /* Déploiement complet de la ligne avec un effet fluide */
    width: 85%;
}

/* --- Keyframes (Chargement initial uniquement) --- */
@keyframes logoFadeDown {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
@keyframes logoFadeUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>