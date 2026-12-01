<?php
/**
 * =====================================================================
 * FICHIER DE CONFIGURATION : connexion à la base de données
 * =====================================================================
 * C'est le SEUL endroit dans tout le projet où on écrit les identifiants
 * de connexion à MySQL. Tous les autres fichiers (modèles) font
 * "require_once .../config/database.php" besh (pour) récupérer $pdo,
 * au lieu de recréer leur propre connexion chacun de son côté.
 * =====================================================================
 */

// Constante pour les liens CSS/JS/images (évite les chemins cassés, "kesr el path")
// ⚠️ À adapter si tu déploies ailleurs qu'en local (XAMPP) : cette URL est
// codée en dur ("hardcodée"), il faudra la changer pour le vrai nom de
// domaine si un jour ce projet est mis en ligne (production).
define('BASE_URL', 'http://localhost/tpphp/crm_bancaire/');

// Infos de connexion MySQL (valeurs par défaut XAMPP en local)
// ⚠️ Ne JAMAIS laisser "root" sans mot de passe une fois en production
// (yaani si le site est réellement mis en ligne sur internet). Idéalement,
// ces valeurs devraient venir de variables d'environnement plutôt que
// d'être écrites en clair ici, pour ne pas les publier par erreur (ex: si
// ce fichier était accidentellement mis sur un GitHub public).
$host = 'localhost';
$dbname = 'bd_bancaire';
$user = 'root';
$password = '';

try {
    // On crée l'objet PDO = notre "pont" entre PHP et MySQL. C'est LUI
    // qu'on utilise ensuite partout ($pdo->prepare(...), $pdo->query(...)).
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);

    // PDO::ATTR_ERRMODE => ERRMODE_EXCEPTION : besh (pour) que toute erreur
    // SQL (ex: mauvaise requête, colonne qui n'existe pas) lève une vraie
    // exception PHP au lieu d'échouer silencieusement sans qu'on le sache.
    // Ça facilite beaucoup le débogage.
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Si la connexion à la base échoue (mauvais mot de passe, MySQL éteint,
    // nom de base incorrect...), on arrive ici.
    // On enregistre l'erreur RÉELLE et technique dans les logs du serveur
    // (error_log), utile pour toi en tant que développeur pour comprendre
    // le problème. Mais on affiche au visiteur un message TRÈS générique :
    // en sécurité, il ne faut jamais montrer les détails techniques d'une
    // erreur (ça peut révéler la structure de la base à un attaquant).
    error_log('Erreur de connexion à la base de données : ' . $e->getMessage());
    die("Erreur de connexion à la base de données. Merci de réessayer plus tard.");
}
