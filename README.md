# CRM Bancaire – Gestion des réclamations

Application web de gestion des réclamations clients, réalisée dans le cadre d'un stage PFA (1 mois) à la Banque Zitouna, agence de Boussalem.

## Fonctionnalités

L'application propose 7 fonctionnalités principales :

- Création des réclamations
- Suivi des réclamations
- Traitement des réclamations
- Consultation du solde et de l'historique
- Virements
- Opérations de dépôt et de retrait
- Consultation des statistiques (vue globale)

## Technologies utilisées

- PHP
- MySQL avec PDO
- Architecture MVC
- HTML, CSS, JavaScript

## Installation

1. Installer un serveur local (XAMPP ou WAMP).
2. Copier le dossier `crm_bancaire` dans `htdocs/tpphp/`.
3. Dans phpMyAdmin, créer une base de données nommée `bd_bancaire`, puis importer le fichier `crm_bancaire/config/bd-bancaire.sql`.
4. Vérifier les paramètres de connexion dans `config/database.php` (par défaut : utilisateur `root`, sans mot de passe).
5. Créer le dossier `uploads/reclamations` à la racine du projet (pour l'envoi des captures d'écran).
6. Créer un compte administrateur dans la table `admin` avec phpMyAdmin (le mot de passe doit être haché avec `password_hash()`).
7. Ouvrir `http://localhost/tpphp/crm_bancaire/` dans le navigateur.

## Auteur

Mohamed Aziz Dhaoui – Étudiant en Licence Science Informatique (Génie Logiciel), ISLAIB
