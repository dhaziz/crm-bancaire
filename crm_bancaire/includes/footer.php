<footer class="main-footer">
    <div class="footer-container">
        <!-- Section description et copyright -->
        <div class="footer-info">
            <div class="footer-logo">
                <span class="logo-main">Zitouna</span>
                <span class="logo-sub">Banque</span>
            </div>
            <p class="copyright">&copy; <?= date('Y') ?> Zitouna Banque. Tous droits réservés.</p>
        </div>

        <!-- Section des liens utiles et légaux -->
        <div class="footer-links">
            <a href="#" class="footer-link">Sécurité & Protection</a>
            <span class="footer-separator">•</span>
            <a href="#" class="footer-link">Mentions Légales</a>
            <span class="footer-separator">•</span>
            <a href="#" class="footer-link">Besoin d'aide ?</a>
        </div>
    </div>
</footer>

<!-- Styles CSS professionnels intégrés pour le Footer -->
<style>
:root {
    --zitouna-green-dark: #074327;
    --zitouna-gold: #C5A059;
    --text-muted: #A0AEC0;
}

.main-footer {
    background-color: var(--zitouna-green-dark);
    color: #ffffff;
    padding: 2.5rem 2rem;
    margin-top: 4rem;
    border-top: 4px solid var(--zitouna-gold);
    font-size: 0.9rem;
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
    text-align: center;
}

/* Tablette et Desktop (Mise en page alignée) */
@media (min-width: 768px) {
    .footer-container {
        flex-direction: row;
        justify-content: space-between;
        text-align: left;
        gap: 0;
    }
}

/* Style du Logo miniature dans le footer */
.footer-logo {
    display: flex;
    flex-direction: column;
    line-height: 1.1;
    margin-bottom: 0.5rem;
}
.footer-logo .logo-main {
    font-size: 1.3rem;
    font-weight: 800;
    color: #ffffff;
    letter-spacing: -0.5px;
}
.footer-logo .logo-sub {
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--zitouna-gold);
    text-transform: uppercase;
    letter-spacing: 2px;
}

.copyright {
    color: var(--text-muted);
    margin: 0;
    font-size: 0.85rem;
}

/* Liens de navigation du footer */
.footer-links {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.8rem;
    align-items: center;
}

.footer-link {
    color: #ffffff;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s ease;
}

.footer-link:hover {
    color: var(--zitouna-gold);
}

.footer-separator {
    color: rgba(255, 255, 255, 0.2);
    user-select: none;
}
</style>