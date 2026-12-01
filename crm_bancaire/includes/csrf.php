<?php
/**
 * =====================================================================
 * PROTECTION CSRF (Cross-Site Request Forgery)
 * =====================================================================
 * Explication simple, style "kifma tfahamha ki twali kbir" (comme si on
 * l'expliquait à quelqu'un qui découvre le concept) :
 *
 * Sans cette protection, un lien piégé sur un AUTRE site (ou un email,
 * ou même une image cachée) pourrait forcer TON navigateur à envoyer une
 * requête vers NOTRE site (ex: "supprimer cette réclamation") pendant que
 * tu es connecté, SANS que tu t'en rendes compte, juste en visitant une
 * page piégée ou en cliquant un lien.
 *
 * Le principe (yaani comment on se protège) :
 * 1. On génère un "jeton" (token) secret unique, stocké dans la session
 *    (donc connu seulement du serveur + du navigateur de CETTE personne).
 * 2. On l'ajoute dans chaque formulaire ou lien qui fait une action
 *    sensible (login, supprimer, résoudre...).
 * 3. Avant d'exécuter l'action, on vérifie que le jeton reçu correspond
 *    bien à celui stocké en session. Un attaquant EXTERNE ne peut pas
 *    connaître ce jeton (il change à chaque session), donc il ne peut
 *    jamais forger une requête valide à distance.
 * =====================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Génère (ou récupère, s'il existe déjà) le jeton CSRF de la session en cours.
 * On garde toujours le MÊME jeton pendant toute la session (on ne le
 * regénère pas à chaque appel), besh (pour) ne pas invalider les
 * formulaires déjà ouverts dans le navigateur de la personne.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        // random_bytes(32) = 32 octets vraiment aléatoires (générés de
        // façon sécurisée par PHP, impossible à deviner).
        // bin2hex(...) = transforme ces octets en texte lisible (0-9, a-f),
        // besh (pour) pouvoir le mettre facilement dans un formulaire HTML.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Affiche directement un champ <input type="hidden"> prêt à coller dans
 * n'importe quel <form>. Utilisation : <?= csrf_field() ?>
 * "hidden" = invisible pour l'utilisateur, mais bien envoyé avec le
 * formulaire au moment du submit.
 */
function csrf_field(): string
{
    // htmlspecialchars() ici est juste une sécurité supplémentaire (au cas
    // où), pour être sûr que le jeton ne casse jamais le HTML.
    $token = htmlspecialchars(csrf_token());
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Vérifie qu'un jeton reçu (via POST ou GET, selon le cas) correspond
 * bien à celui stocké dans la session actuelle.
 *
 * hash_equals() (au lieu d'un simple "==") évite les attaques dites
 * "timing attack" : une comparaison normale de chaînes de caractères peut,
 * dans de rares cas, être un tout petit peu plus lente ou plus rapide
 * selon où est la première différence, ce qui pourrait théoriquement
 * donner un indice à un attaquant très patient. hash_equals() compare
 * toujours en un temps constant, donc aucune fuite d'info possible.
 */
function csrf_verifier(?string $tokenRecu): bool
{
    if (empty($tokenRecu) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $tokenRecu);
}

/**
 * Raccourci pratique : vérifie le jeton ET arrête TOUT DE SUITE le script
 * (avec un message clair) s'il n'est pas valide. À appeler en tout début
 * de traitement d'une action sensible (supprimer, résoudre, se connecter...),
 * AVANT de toucher à quoi que ce soit dans la base de données.
 */
function csrf_verifier_ou_bloquer(?string $tokenRecu): void
{
    if (!csrf_verifier($tokenRecu)) {
        http_response_code(403); // 403 = "Interdit" en langage HTTP standard
        die("Requête refusée : jeton de sécurité invalide ou expiré. Merci de recharger la page et réessayer.");
    }
}
