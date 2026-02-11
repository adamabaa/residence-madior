<?php
/**
 * Configuration de la Base de Données
 * Fichier de connexion à MySQL pour Résidence Madior
 */

// Configuration de la base de données - À PERSONNALISER
define('DB_HOST', 'localhost');           // Hôte de la base de données
define('DB_NAME', 'residence_madior');     // Nom de la base de données
define('DB_USER', 'root');                 // Nom d'utilisateur MySQL
define('DB_PASS', '');                     // Mot de passe MySQL
define('DB_CHARSET', 'utf8mb4');

// Options PDO pour une meilleure sécurité
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

try {
    // Création de la connexion PDO
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // En production, ne jamais afficher les détails de l'erreur
    // Utiliser un système de log à la place
    error_log('Erreur de connexion BD: ' . $e->getMessage());
    
    // Message générique pour l'utilisateur
    die(json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données. Veuillez réessayer plus tard.'
    ]));
}

// Fonction helper pour les requêtes sécurisées
function db_query($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log('Erreur BD: ' . $e->getMessage());
        return false;
    }
}

// Fonction pour obtenir tous les résultats
function db_fetch_all($sql, $params = []) {
    $stmt = db_query($sql, $params);
    return $stmt ? $stmt->fetchAll() : [];
}

// Fonction pour obtenir un seul résultat
function db_fetch_one($sql, $params = []) {
    $stmt = db_query($sql, $params);
    return $stmt ? $stmt->fetch() : null;
}

// Fonction pour obtenir le dernier ID inséré
function db_last_insert_id() {
    global $pdo;
    return $pdo->lastInsertId();
}
?>